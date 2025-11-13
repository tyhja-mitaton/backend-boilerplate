<?php

namespace app\modules\profiles\controllers;

use app\components\DbTokenService;
use app\components\helpers\MyHelper;
use app\components\helpers\Password;
use app\components\MainApiController;
use app\modules\params\models\Param;
use app\modules\profiles\models\api\ChangePassword;
use app\modules\profiles\models\api\FinishProfile;
use app\modules\profiles\models\api\Poster;
use app\modules\profiles\models\api\ResendPassword;
use app\modules\profiles\models\api\AuthorizationForm;
use app\modules\profiles\models\api\RegisterByEmail;
use app\modules\profiles\models\api\UpdateDelivery;
use app\modules\profiles\models\api\UpdateProfile;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileRefreshToken;
use app\modules\recipes\models\RecipeLikeService;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\db\ActiveRecord;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\helpers\VarDumper;
use yii\rest\CreateAction;
use yii\web\NotFoundHttpException;
use yii\web\UnauthorizedHttpException;

/**
 * CRUD actions for Profile model.
 */
class ApiController extends MainApiController
{
    public $logExceptActions = ['promo-dates', 'profile'];

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $exceptActions = ['authorization', 'register-by-email', 'promo-dates', 'resend-password', 'refresh-token'];
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['except'] = $exceptActions;
        $behaviors['authenticator']['optional'] = ['poster'];
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'except' => $exceptActions,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => ['poster'],
                        'roles' => ['?', '@'],
                    ],
                    [
                        'allow' => true,
                        'actions' => $exceptActions,
                        'roles' => ['?'],
                    ],
                    [
                        'allow' => true,
                        'actions' => ['profile', 'logout', 'update-delivery', 'change-password', 'finish-profile'],
                        'roles' => ['@'],
                    ],
                ])
            ],
        ]);
    }

    /**
     * @return array[]
     */
    public function actions(): array
    {
        return [
            'poster' => [
                'class' => CreateAction::class,
                'modelClass' => Poster::class,
            ],
        ];
    }

    /**
     * @return AuthorizationForm|string
     * @throws Exception
     */
    public function actionAuthorization(): AuthorizationForm|string
    {
        $model = new AuthorizationForm();
        $model->load(Yii::$app->request->post(), '');
        if ($model->login()) {
            if ($model->_profile->email_confirm === 'no') {
                $model->_profile->updateAttributes([
                    'email_confirm' => 'yes',
                    'email_confirm_at' => MyHelper::now()
                ]);
            }

            $tokenService = new DbTokenService();
            $token = $tokenService->generateJwt($model->_profile);
            $tokenService->generateRefreshToken($model->_profile);

            Profile::sendLog('User authorization.', $model->_profile, 'UserAuthorization');
            return ['token' => $token->toString()];
        }
        $model->_profile = null;
        return $model;
    }

    /**
     * @return array|string[]
     * @throws NotFoundHttpException
     * @throws \yii\web\ServerErrorHttpException
     * @throws \yii\web\UnauthorizedHttpException
     */
    public function actionRefreshToken(): array
    {
        $refreshToken = Yii::$app->request->cookies->getValue('refresh-token');

        if (!$refreshToken) {
            throw new \yii\web\UnauthorizedHttpException('No refresh token found.');
        }

        $tokenService = new DbTokenService();
        if (Yii::$app->request->getIsPost()) {
            $profile = $tokenService->validateRefreshToken($refreshToken);
            $token = $tokenService->generateJwt($profile);

            return [
                'status' => 'ok',
                'token' => $token->toString(),
            ];

        } elseif (Yii::$app->request->getIsDelete()) {
            $tokenService->revokeRefreshToken($refreshToken);
            return ['status' => 'ok'];
        } else {
            throw new \yii\web\UnauthorizedHttpException('The user is inactive.');
        }
    }

    /**
     * @return RegisterByEmail|bool
     */
    public function actionLogout(): RegisterByEmail|bool
    {
        $profile = Yii::$app->user->identity;
        if (!$profile) {
            throw new UnauthorizedHttpException('Пользователь не авторизован.');
        }

        ProfileRefreshToken::deleteAll(['profile_id' => $profile->id]);
        $profile->updateAttributes(['token_hash' => null]);
        return [
            'status' => 'success',
            'message' => 'Вы вышли из системы.',
        ];
    }

    /**
     * @return Profile
     */
    public function actionProfile(): Profile
    {
        return \app\modules\profiles\models\api\Profile::findOne(Yii::$app->user->id);
    }

    /**
     * @return RegisterByEmail|bool
     */
    public function actionRegisterByEmail(): RegisterByEmail|bool
    {
        $model = new RegisterByEmail();
        $model->load(Yii::$app->request->post(), '');

        if ($model->validate() && $model->save()) {
            Profile::sendLog('User registration by email.', $model, 'UserRegisterByEmail');
            return true;
        }

        return $model;
    }

    /**
     * @return bool|UpdateDelivery|ActiveRecord
     * @throws NotFoundHttpException|\yii\db\Exception
     */
    public function actionUpdateDelivery(): bool|UpdateDelivery|ActiveRecord
    {
        /* @var $model UpdateDelivery */
        $model = UpdateDelivery::firstOrFail(['id' => Yii::$app->user->id]);
        $post = [];
        $fields = [
            'delivery_fullname',
            'delivery_phone',
            'delivery_region',
            'delivery_city',
            'delivery_street',
            'delivery_home',
            'delivery_bilding',
            'delivery_structure',
            'delivery_flat',
            'delivery_index',
            'delivery_agree',
        ];
        foreach (Yii::$app->request->post() as $postKey => $postValue) {
            if (ArrayHelper::isIn($postKey, $fields)) {
                $post[$postKey] = $postValue;
            }
        }
        $model->load($post, '');
        if ($model->validate()) {
            $model->save();
            return true;
        }

        return $model;
    }

    /**
     * @return bool|UpdateProfile|ActiveRecord
     * @throws NotFoundHttpException|\yii\db\Exception
     * @throws GuzzleException
     */
    public function actionUpdateProfile(): bool|UpdateProfile|ActiveRecord
    {
        /* @var $model UpdateProfile */
        $model = UpdateProfile::firstOrFail(['id' => Yii::$app->user->id]);
        $post = [];
        $fields = [
            'email',
            'phone',
            'first_name',
            'last_name',
            'patronymic',
            'birthday',
            'city',
            'region',
            'ya_id',
            "password_new",
            "password_new_confirm",
        ];
        foreach (Yii::$app->request->post() as $postKey => $postValue) {
            if (ArrayHelper::isIn($postKey, $fields)) {
                $post[$postKey] = $postValue;
            }
        }
        $model->load($post, '');
        if ($model->password_new && $model->password_new !== $model->password_new_confirm){
            $model->addError('password_new_confirm', 'Подтердите новый пароль');
        }
        if ($model->password_new && $model->password_new === $model->password_new_confirm){
            $model->password_hash = Password::hash($model->password_new);
            $model->password_crypt = Password::encrypt($model->password_new);
            $model->sendResendPasswordEmail();
        }
        if ($model->validate()) {
            $model->save();
            Profile::sendLog('User update profile.', $model, 'UserUpdateProfile');
            return true;
        }

        return $model;
    }

    /**
     * @return bool|FinishProfile|ActiveRecord
     * @throws NotFoundHttpException|\yii\db\Exception
     */
    public function actionFinishProfile(): bool|FinishProfile|ActiveRecord
    {
        /* @var $model FinishProfile */
        $model = FinishProfile::firstOrFail(['id' => Yii::$app->user->id]);
        $post = [];
        $fields = [
            'email',
            'phone',
            'first_name',
            'last_name',
            'patronymic',
            'birthday',
            'city',
            'region',
            'ya_id',
            'agree_rules',
            'agree_pd',
            'agree_other',
        ];
        foreach (Yii::$app->request->post() as $postKey => $postValue) {
            if (ArrayHelper::isIn($postKey, $fields)) {
                $post[$postKey] = $postValue;
            }
        }
        $model->load($post, '');
        if ($model->validate()) {
            $model->save();
            return true;
        }

        return $model;
    }

    /**
     * @return ResendPassword|bool
     * @throws GuzzleException
     */
    public function actionResendPassword(): ResendPassword|bool
    {
        $model = new ResendPassword();
        $model->load(Yii::$app->request->post(), '');
        if ($model->validate()) {
            $profile = Profile::find()->where(['email' => $model->email])->one();
            if ($profile) {
                $profile->generatedTempPassword();
                $profile->sendTempPasswordEmail();
                $profile->sendResendPasswordEmail(true);
                return true;
            }
            $model->addError('email', 'Участник не найден!');
        }
        return $model;
    }

    /**
     * @return ChangePassword|bool
     * @throws \yii\db\Exception
     */
    public function actionChangePassword(): ChangePassword|bool
    {
        $model = new ChangePassword();
        $model->load(Yii::$app->request->post(), '');
        if ($model->validate()) {
            $profile = Yii::$app->user->identity;
            if ($profile) {
                $profile->setNewPassword($model->new_password);
                if (!$profile->save(true, [
                    'password_hash', 'password_crypt', 'temp_password_hash', 'temp_password_used', 'temp_password_expires_at'
                ])) {
                    Yii::error(VarDumper::dumpAsString($profile->errors));
                    return false;
                }
                //$profile->sendResendPasswordEmail();
                return true;
            }
        }
        return $model;
    }

    /**
     * @return array
     */
    public function actionPromoDates(): array
    {
        $promoStartDateTime = Param::getParam('promoStartDateTime');
        $promoFinishDateTime = Param::getParam('promoFinishDateTime');
        return [
            'startDate' => $promoStartDateTime,
            'finishDate' => $promoFinishDateTime,
            'started' => time() >= strtotime($promoStartDateTime),
            'finished' => time() >= strtotime($promoFinishDateTime),
        ];
    }
}
