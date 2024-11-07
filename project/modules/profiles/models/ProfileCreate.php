<?php

namespace app\modules\profiles\models;

use app\components\helpers\Password;
use Yii;
use yii\base\Exception;

/**
 * ProfileSearch represents the model behind the search form of `app\modules\profiles\models\Profile`.
 */
class ProfileCreate extends Profile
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
            [['auth_key'], 'string'],
            [['status'], 'string', 'max' => 20],
            [['first_name', 'patronymic', 'last_name', 'email', 'phone', 'password', 'password_hash', 'password_crypt'], 'string', 'max' => 255],
            [['email'], 'unique'],
            [['email'], 'email'],
            [['id'], 'integer'],
            [['email', 'phone', 'first_name', 'last_name', 'patronymic', 'password_hash', 'password_crypt', 'auth_key', 'status', 'created_at', 'updated_at'], 'safe'],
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
     * @throws Exception
     */
    public function beforeSave($insert): bool
    {
        if (!$this->password){
            $this->password = Yii::$app->security->generateRandomString(10);
        }
        if ($insert && $this->password !== '') {
            $this->password_hash = Password::hash($this->password);
            $this->password_crypt = Password::encrypt($this->password);
        }
        if ($insert && !$this->ip){
            $this->ip = Yii::$app->request->getUserIP();
        }
        return parent::beforeSave($insert);
    }

    public static function create($regBot, $email, $telegramId, ): Profile
    {
        $model = new self();
        $model->reg_bot = $regBot;
        $model->email = $email;
        $model->telegram_id = $telegramId;
        $model->save(false);

        return Profile::findOne([
            'telegram_id' => $telegramId,
        ]);
    }

}
