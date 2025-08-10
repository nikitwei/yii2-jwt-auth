<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class MsLogin extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%ms_login}}';
    }

    public function rules()
    {
        return [
            [['user_id', 'username', 'password'], 'required'],
            [['user_id'], 'integer'],
            [['username'], 'string', 'max' => 255],
            [['username'], 'unique'],
            [['password', 'salt', 'access_token'], 'string', 'max' => 255],
            [['token_expires_at'], 'safe'],
        ];
    }

    public function getUser()
    {
        return $this->hasOne(MsUser::class, ['id' => 'user_id']);
    }

    public function setPassword($password)
    {
        $this->salt = Yii::$app->security->generateRandomString();
        $this->password = Yii::$app->security->generatePasswordHash($password . $this->salt);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password . $this->salt, $this->password);
    }

    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username]);
    }

    public static function findByAccessToken($token)
    {
        if (!$token) {
            return null;
        }

        return static::find()
            ->where(['access_token' => $token])
            ->andWhere(['>', 'token_expires_at', date('Y-m-d H:i:s')])
            ->one();
    }

    public function generateAccessToken($expiration = 86400) // 24 hours default
    {
        $this->access_token = Yii::$app->security->generateRandomString(64);
        $this->token_expires_at = date('Y-m-d H:i:s', time() + $expiration);
        return $this->access_token;
    }

    public function isTokenExpired()
    {
        return $this->token_expires_at && strtotime($this->token_expires_at) < time();
    }

    public function revokeToken()
    {
        $this->access_token = null;
        $this->token_expires_at = null;
        return $this->save();
    }

    /**
     * Authenticate user and handle single login with Bearer token
     */
    public static function authenticateUser($username, $password, $ipAddress = null, $userAgent = null)
    {
        if (!$username || !$password) {
            return [
                'success' => false,
                'message' => 'Username and password are required'
            ];
        }

        $login = self::findByUsername($username);

        if (!$login || !$login->validatePassword($password)) {
            return [
                'success' => false,
                'message' => 'Invalid username or password'
            ];
        }

        $user = $login->user;

        // For single login: revoke existing token by setting it to null
        self::updateAll(['access_token' => null, 'token_expires_at' => null], ['user_id' => $user->id]);

        // Generate new access token for current login
        $login->refresh(); // Refresh the model to get updated data
        $accessToken = $login->generateAccessToken();

        if (!$login->save()) {
            return [
                'success' => false,
                'message' => 'Failed to generate access token'
            ];
        }

        // Log the login activity
        TrLoginActivity::logActivity($user->id, 'login', $ipAddress, $userAgent);

        return [
            'success' => true,
            'message' => 'Login successful',
            'user' => $user->toArray(),
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => 86400 // 24 hours
        ];
    }

    /**
     * Logout user by revoking token
     */
    public static function logoutUser($accessToken)
    {
        if (!$accessToken) {
            return [
                'success' => false,
                'message' => 'Access token required'
            ];
        }

        $login = self::findByAccessToken($accessToken);

        if (!$login) {
            return [
                'success' => false,
                'message' => 'Invalid or expired token'
            ];
        }

        $userId = $login->user_id;

        // Log the logout activity
        TrLoginActivity::logActivity($userId, 'logout');

        // Revoke token
        $login->revokeToken();

        return [
            'success' => true,
            'message' => 'Logout successful'
        ];
    }
}