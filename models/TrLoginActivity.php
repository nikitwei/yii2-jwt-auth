<?php
namespace app\models;

use yii\db\ActiveRecord;

class TrLoginActivity extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%tr_login_activity}}';
    }

    public function rules()
    {
        return [
            [['user_id', 'activity_type'], 'required'],
            [['user_id'], 'integer'],
            [['activity_type'], 'string', 'max' => 20],
            [['activity_type'], 'in', 'range' => ['login', 'logout']],
            [['activity_time'], 'safe'],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string'],
        ];
    }

    public function getUser()
    {
        return $this->hasOne(MsUser::class, ['id' => 'user_id']);
    }

    /**
     * Log user activity (login/logout)
     */
    public static function logActivity($userId, $activityType, $ipAddress = null, $userAgent = null)
    {
        $activity = new static();
        $activity->user_id = $userId;
        $activity->activity_type = $activityType;
        $activity->ip_address = $ipAddress;
        $activity->user_agent = $userAgent;

        return $activity->save();
    }

    /**
     * Get user's login activities
     */
    public static function getUserActivities($userId, $limit = 50)
    {
        return self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['activity_time' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get recent login activities
     */
    public static function getRecentActivities($limit = 100)
    {
        return self::find()
            ->with(['user'])
            ->orderBy(['activity_time' => SORT_DESC])
            ->limit($limit)
            ->all();
    }
}