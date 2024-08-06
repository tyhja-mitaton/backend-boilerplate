<?php

namespace app\modules\profiles\models\api;

use Exception;
use sizeg\jwt\Jwt;
use Yii;
use yii\base\Model;
use app\modules\profiles\models\Profile;

/**
 * Class ProfileAuthorizationForm
 *
 * @property-read null|Profile $profile
 */
class AuthorizationForm extends Model
{
    /** @var string */
    public $email;

    /** @var string */
    public $password;

    /** @var Profile $_profile */
    public $_profile;

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            // profilename and password are both required
            [['email', 'password'], 'required'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $profile = $this->getProfile();
            if (!$profile || !$profile->validatePassword($this->password)) {
                $this->addError($attribute, 'Неверный Email или пароль');
            }
        }
    }

    /**
     * Logs in a profile using the provided profilename and password.
     *
     * @return bool
     * @throws Exception
     */
    public function login(): bool
    {
        if ($this->validate()) {
            return $this->_profile->login();
        }
        return false;
    }

    /**
     * @return Profile|null
     */
    protected function getProfile(): ?Profile
    {
        if ($this->_profile === null) {
            $this->_profile = Profile::findOne(['email' => $this->email]);
        }
        return $this->_profile;
    }
}