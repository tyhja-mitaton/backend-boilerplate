<?php

namespace app\modules\profiles\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "profile_refresh_tokens".
 *
 * @property int $id
 * @property int $profile_id
 * @property string $token
 * @property string $ip
 * @property string $user_agent
 * @property string $created_at
 *
 * @property Profile $profile
 */
class ProfileRefreshToken extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%profile_refresh_tokens}}';
    }

    public function rules()
    {
        return [
            [['profile_id', 'token', 'ip', 'user_agent', 'created_at'], 'required'],
            [['profile_id'], 'integer'],
            [['created_at'], 'safe'],
            [['token', 'user_agent'], 'string', 'max' => 1000],
            [['ip'], 'string', 'max' => 50],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'profile_id' => 'Profile ID',
            'token' => 'Refresh Token',
            'ip' => 'IP Address',
            'user_agent' => 'User Agent',
            'created_at' => 'Created At (UTC)',
        ];
    }

    /**
     * Связь с профилем
     */
    public function getProfile()
    {
        return $this->hasOne(Profile::class, ['id' => 'profile_id']);
    }
}
