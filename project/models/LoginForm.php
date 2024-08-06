<?php

namespace app\models;

use Exception;
use sizeg\jwt\Jwt;
use Yii;
use app\modules\users\models\User;
use yii\base\Model;

/**
 * LoginForm is the model behind the login form.
 *
 * @property-read User|null $user
 *
 */
class LoginForm extends Model
{
    //Время жизни токена 7 дней,
    public const AUTH_TOKEN_EXPIRE_TIME = 60 * 60 * 24 * 7;

    public $username;
    public $password;
    public $code;
    public $rememberMe = true;

    /* @var $_user User */
    private $_user = false;


    /**
     * @return array the validation rules.
     */
    public function rules(): array
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
            [['code'], 'match', 'pattern' => '/^(\d{4})$/u', 'message' => 'Код должен состоять из 4 цифр'],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'username' => 'Email',
            'password' => 'Пароль',
            'rememberMe' => 'Запомнить меня',
            'code' => 'Код',
        ];
    }

    /**
     * Logs in a user using the provided username and password.
     * @return bool whether the user is logged in successfully
     * @throws Exception
     */
    public function login(): bool
    {
        if ($this->validate()) {
            if ($this->_user->auth_key) {
                $token = Yii::$app->jwt->getParser()->parse($this->_user->auth_key);
                if ($token && !$token->isExpired(new \DateTimeImmutable())){
                    Yii::$app->user->login($this->_user, static::AUTH_TOKEN_EXPIRE_TIME);
                    return true;
                }
            }
            /** @var $jwt Jwt */
            $jwt = Yii::$app->jwt;
            $signer = $jwt->getSigner();
            $key = $jwt->getSignerKey();
            $issueAt = new \DateTimeImmutable();
            $expiresAt = new \DateTimeImmutable(date('Y-m-d H:i:s', time() + static::AUTH_TOKEN_EXPIRE_TIME));
            $access_token = $jwt->getBuilder()
                ->issuedAt($issueAt)
                ->expiresAt($expiresAt)
                ->withClaim('uid', $this->_user->id)
                ->getToken($signer, $key);
            $this->_user->auth_key = $access_token->toString();
            $this->_user->save();
            return Yii::$app->user->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 30 : 0);
        }
        return false;
    }

    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    public function getUser(): ?User
    {
        if ($this->_user === false) {
            $this->_user = User::find()->where(['email' => $this->username])->one();
        }

        return $this->_user;
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword(string $attribute, $params)
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();
            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Неверный Email или пароль');
            }
        }
    }

}
