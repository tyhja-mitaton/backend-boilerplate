<?php

namespace app\controllers;

use app\components\DeveloperTG;
use app\components\helpers\MyHelper;
use app\components\interfaces\GenderInterface;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\params\models\Param;
use app\modules\profiles\models\ProfileCreate;
use Exception;
use Yii;
use yii\authclient\AuthAction;
use yii\authclient\OAuth2;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\Response;

class OauthController extends Controller
{
    public $layout = 'main-login';

    public function actions(): array
    {
        return [
            'yandex' => [
                'class' => AuthAction::class,
                'defaultClientId' => 'yandex',
                'clientIdGetParamName' => 'service',
                'successCallback' => [$this, 'onAuthSuccess'],
            ],
            'google' => [
                'class' => AuthAction::class,
                'defaultClientId' => 'google',
                'clientIdGetParamName' => 'service',
                'successCallback' => [$this, 'onAuthSuccess'],
            ],
            'mailru' => [
                'class' => AuthAction::class,
                'defaultClientId' => 'mailru',
                'clientIdGetParamName' => 'service',
                'successCallback' => [$this, 'onAuthSuccess'],
            ],
            'vk' => [
                'class' => AuthAction::class,
                'defaultClientId' => 'vk',
                'clientIdGetParamName' => 'service',
                'successCallback' => [$this, 'onAuthSuccess'],
            ],
        ];
    }

    /**
     * @throws \yii\db\Exception
     * @throws \yii\base\Exception
     * @throws Exception
     */
    public function onAuthSuccess(OAuth2 $client): Response
    {
        $clientID = $client->id;
        $attributes = $client->getUserAttributes();
        $frontendUrl = Param::findOne(['param' => 'frontendUrl'])?->value;
        if ($attributes) {
            //(new DeveloperTG())->sendMessage(Json::encode($attributes));
            $id = ArrayHelper::keyExists('id', $attributes) ? $attributes['id'] : null;
            $email = null;
            $emailFind = false;
            $first_name_field = 'first_name';
            $last_name_field = 'first_name';
            $login_field = 'login';
            $gender_field = 'gender';
            $gender_map = [
                'male' => 'male',
                'female' => 'female',
            ];
            if ($clientID === 'yandex') {
                $email = ArrayHelper::keyExists('emails', $attributes) && is_array($attributes['emails']) && count($attributes['emails']) ? $attributes['emails'][0] : null;
                $gender_field = 'sex';
                $gender_map = ['m' => 'male', 'f' => 'female'];
            } elseif ($clientID === 'google') {
                $login_field = 'email';
                $first_name_field = 'given_name';
                $last_name_field = 'family_name';
                $email = ArrayHelper::keyExists('email', $attributes) ? $attributes['email'] : null;
            } elseif ($clientID === 'mailru') {
                $login_field = 'email';
                $email = ArrayHelper::keyExists('email', $attributes) ? $attributes['email'] : null;
            } elseif ($clientID === 'vk') {
                $login_field = 'email';
                $email = ArrayHelper::keyExists('email', $attributes) ? $attributes['email'] : null;
            }
            if (!is_null($email)){
                $emailFind = true;
            }
            $finish = 'yes';
            if (!$email) {
                $finish = 'no';
                $email = $id . '@' . $clientID . '.temp';
            }
            $profile = ProfileCreate::findOne(['soc_' . $clientID => $id]);
            if (!$profile && $email) {
                $profile = ProfileCreate::findOne(['email' => $email]);
            }
            //если емайл приходит, но был ранее не подтержден, будем считать что подтвержден
            if ($emailFind && $profile && $email && $profile->email === $email && $profile->email_confirm === 'no'){
                $profile->updateAttributes([
                    'email_confirm' => 'yes',
                    'email_confirm_at' => MyHelper::now()
                ]);
            }
            $first = 0;
            if (!$profile) {
                $first = 1;
                $profile = new ProfileCreate();
                $profile->email = $email;
                $profile->finish = $finish;
                $profile->email_confirm = $finish;
                $profile->email_confirm_at = $finish === 'yes' ? MyHelper::now() : null;
                $profile->first_name = ArrayHelper::keyExists($first_name_field, $attributes) ? $attributes[$first_name_field] : null;
                $profile->last_name = ArrayHelper::keyExists($last_name_field, $attributes) ? $attributes[$last_name_field] : null;
                $profile->login = ArrayHelper::keyExists($login_field, $attributes) ? $attributes[$login_field] : null;
                $profile->birthday = ArrayHelper::keyExists('birthday', $attributes) ? date('Y-m-d', strtotime($attributes['birthday'])) : null;
                $gender = ArrayHelper::keyExists($gender_field, $attributes) && ArrayHelper::keyExists($attributes[$gender_field], $gender_map) ? $gender_map[$attributes[$gender_field]] : GenderInterface::GENDER_UNKNOWN;
                $profile->gender = is_null($gender) ? GenderInterface::GENDER_UNKNOWN : $gender;
                $profile->phone = ArrayHelper::keyExists('default_phone', $attributes) && is_array($attributes['default_phone']) && ArrayHelper::keyExists('number', $attributes['default_phone']) ? MyHelper::onlyNumber($attributes['default_phone']['number']) : null;
                $profile->password = Yii::$app->security->generateRandomString(10);
                if (!$profile->save()) {
                    return $this->redirect($frontendUrl . '?' . http_build_query([
                            'first' => 0,
                            'result' => 0,
                            'message' => implode(',', $profile->getFirstErrors())
                        ]));
                }
            }
            $profile->updateAttributes([
                'soc_' . $clientID => $id
            ]);
            $profile->login();
            return $this->redirect($frontendUrl . '?' . http_build_query([
                    'first' => $first,
                    'result' => $profile->email_confirm === 'yes' ? 1 : 0,
                    'auth_key' => $profile->auth_key
                ]));
        }
        return $this->redirect($frontendUrl . '?' . http_build_query([
                'first' => 0,
                'result' => 0,
                'message' => 'Ошибка. Обратитесь с службу поддержки.'
            ]));
    }
}
