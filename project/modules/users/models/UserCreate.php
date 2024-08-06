<?php

namespace app\modules\users\models;

use app\components\helpers\Password;

/**
 * UserSearch represents the model behind the search form of `app\modules\users\models\User`.
 */
class UserCreate extends User
{
    public $password = '';

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['email', 'password'], 'required'],
            [['created_at', 'updated_at'], 'safe'],
            [['role'], 'string', 'max' => 255],
            [['auth_key'], 'string'],
            [['status'], 'string', 'max' => 20],
            [['first_name', 'patronymic', 'last_name', 'email', 'phone', 'password', 'password_hash', 'password_crypt'], 'string', 'max' => 255],
            [['email'], 'unique'],
            [['email'], 'email'],
            [['id'], 'integer'],
            [['email', 'phone', 'first_name', 'last_name', 'patronymic', 'password_hash', 'password_crypt', 'auth_key', 'status', 'role', 'created_at', 'updated_at'], 'safe'],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return array_merge(parent::attributeLabels(), [
            'password' => 'Пароль',
        ]);
    }

    /**
     * @param $insert
     * @return bool
     */
    public function beforeSave($insert): bool
    {
        if ($insert && $this->password !== '') {
            $this->password_hash = Password::hash($this->password);
            $this->password_crypt = Password::encrypt($this->password);
        }
        return parent::beforeSave($insert);
    }

}
