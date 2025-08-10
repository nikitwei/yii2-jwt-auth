<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

class MsUser extends ActiveRecord implements IdentityInterface
{
    public static function tableName()
    {
        return '{{%ms_user}}';
    }

    public function rules()
    {
        return [
            [['firstname', 'lastname', 'email'], 'required'],
            [['firstname', 'lastname'], 'string', 'max' => 100],
            [['email'], 'string', 'max' => 255],
            [['email'], 'email'],
            [['email'], 'unique'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'firstname' => 'First Name',
            'lastname' => 'Last Name',
            'email' => 'Email',
        ];
    }

    public function getLogin()
    {
        return $this->hasOne(MsLogin::class, ['user_id' => 'id']);
    }

    public function getLoginActivities()
    {
        return $this->hasMany(TrLoginActivity::class, ['user_id' => 'id']);
    }

    // IdentityInterface implementation
    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        $login = MsLogin::findByAccessToken($token);
        return $login ? $login->user : null;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return $this->login ? $this->login->access_token : null;
    }

    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    public function fields()
    {
        return [
            'id',
            'firstname',
            'lastname',
            'email',
        ];
    }

    /**
     * Create a new user with login credentials
     */
    public static function createUserWithLogin($userData, $loginData)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // Create user
            $user = new self();
            $user->firstname = $userData['firstname'];
            $user->lastname = $userData['lastname'];
            $user->email = $userData['email'];

            if (!$user->validate()) {
                return [
                    'success' => false,
                    'message' => 'User validation failed',
                    'errors' => $user->errors
                ];
            }

            if (!$user->save()) {
                throw new \Exception('Failed to create user');
            }

            // Create login credentials
            $login = new MsLogin();
            $login->user_id = $user->id;
            $login->username = $loginData['username'];
            $login->setPassword($loginData['password']);

            if (!$login->validate()) {
                return [
                    'success' => false,
                    'message' => 'Login validation failed',
                    'errors' => $login->errors
                ];
            }

            if (!$login->save()) {
                throw new \Exception('Failed to create login credentials');
            }

            $transaction->commit();

            return [
                'success' => true,
                'message' => 'User created successfully',
                'user' => $user->toArray()
            ];

        } catch (\Exception $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Create a new user (without login credentials)
     */
    public static function createUser($userData)
    {
        $user = new self();
        $user->firstname = $userData['firstname'];
        $user->lastname = $userData['lastname'];
        $user->email = $userData['email'];

        if ($user->save()) {
            return [
                'success' => true,
                'message' => 'User created successfully',
                'data' => $user
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to create user',
            'errors' => $user->errors
        ];
    }

    /**
     * Update user data
     */
    public function updateUser($userData)
    {
        $this->firstname = $userData['firstname'] ?? $this->firstname;
        $this->lastname = $userData['lastname'] ?? $this->lastname;
        $this->email = $userData['email'] ?? $this->email;

        if ($this->save()) {
            return [
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $this
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to update user',
            'errors' => $this->errors
        ];
    }

    /**
     * Delete user
     */
    public function deleteUser()
    {
        if ($this->delete()) {
            return [
                'success' => true,
                'message' => 'User deleted successfully'
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to delete user'
        ];
    }

    /**
     * Get all users
     */
    public static function getAllUsers()
    {
        $users = self::find()->all();

        return [
            'success' => true,
            'data' => $users
        ];
    }

    /**
     * Get user by ID
     */
    public static function getUserById($id)
    {
        $user = self::findOne($id);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }

        return [
            'success' => true,
            'data' => $user
        ];
    }
}