<?php

namespace app\modules\profiles\controllers;

use app\components\graylog\GrayLogger;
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
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\db\ActiveRecord;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\rest\CreateAction;
use yii\web\NotFoundHttpException;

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
        $exceptActions = ['authorization', 'register-by-email', 'promo-dates', 'resend-password'];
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
        if (!$model->login()) {
            if ($model->_profile->email_confirm === 'no') {
                $model->_profile->updateAttributes([
                    'email_confirm' => 'yes',
                    'email_confirm_at' => MyHelper::now()
                ]);
            }
            GrayLogger::action(
                'User authorization - ' . Yii::$app->request->url,
                '',
                [],
                __METHOD__);
            return $model->_profile->auth_key;
        }
        $model->_profile = null;
        return $model;
    }

    /**
     * @return RegisterByEmail|bool
     */
    public function actionLogout(): RegisterByEmail|bool
    {
        /* @var $profile Profile */
        $profile = Yii::$app->user->identity;
        $profile?->updateAttributes(['auth_key' => null]);
        return true;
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

        if ($model->validate()) {
            $model->save();
            GrayLogger::action(
                'User registration - ' . Yii::$app->request->url,
                '',
                ['profile' => $model->id],
                __METHOD__);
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
            GrayLogger::action(
                'User update profile - ' . Yii::$app->request->url,
                '',
                ['profile' => $model->id],
                __METHOD__);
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
                $profile->password_hash = Password::hash($model->new_password);
                $profile->password_crypt = Password::encrypt($model->new_password);
                $profile->save();
                $profile->sendResendPasswordEmail();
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
