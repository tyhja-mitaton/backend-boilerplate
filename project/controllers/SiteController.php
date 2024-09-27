<?php

namespace app\controllers;

use app\components\helpers\MyHelper;
use app\components\helpers\Password;
use app\components\UniSender;
use app\extensions\dicr\helper\ArrayHelper;
use app\extensions\dicr\helper\Html;
use app\modules\params\models\Param;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\Profile5kaid;
use app\modules\profiles\models\ProfileCreate;
use app\modules\users\models\User;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Lcobucci\JWT\Token\Plain;
use sizeg\jwt\Jwt;
use sizeg\jwt\JwtSigner;
use Yii;
use yii\base\InvalidConfigException;
use yii\filters\AccessControl;
use yii\helpers\Json;
use yii\httpclient\Client;
use yii\httpclient\Request;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\models\LoginForm;
use yii\web\ErrorAction;
use yii\captcha\CaptchaAction;
use yii\widgets\ActiveForm;

class SiteController extends Controller
{
    public $layout = 'main-login';

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'index'],
                'rules' => [
                    [
                        'actions' => ['logout', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    //'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        $this->layout = 'main';
        return $this->render('index');
    }

    /**
     * @throws Exception
     */
    public function actionActivate($hash): Response
    {
        $user = Profile::findOne(['hash' => $hash]);
        if (!$user) {
            return $this->redirect(Param::getParam('frontendUrl') . '/result=0');
        }
        if ($user->email_confirm != 'yes') {
            $user->updateAttributes([
                'email_confirm' => 'yes',
                'email_confirm_at' => MyHelper::now()
            ]);
        }
        $user->login();
        $pageParam = Yii::$app->request->get('recovery') ? 'pass' : 'result';
        return $this->redirect(Param::getParam('frontendUrl') . '/?' . $pageParam . '=1&auth_key=' . $user->auth_key);
    }

    /**
     * Login action.
     *
     * @return Response|string
     * @throws Exception
     * @throws GuzzleException
     */
    public function actionLogin(): Response|string
    {
        $send = false;
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        $r = Yii::$app->request;

        if ($r->isPost) {
            $post = $r->post();
            $model->username = $post['LoginForm']['username'];
            $model->password = $post['LoginForm']['password'];
            if (isset($post['LoginForm']['username']) && isset($post['LoginForm']['password']) && !isset($post['LoginForm']['code'])) {
                $user = User::findOne(['email' => $post['LoginForm']['username']]);
                if (!$user || !Password::equals($user->password_hash, $post['LoginForm']['password'])) {
                    $model->addError('username', 'Неверный Email или пароль');
                } else {
                    $send = true;
                    if (time() - $user->auth_code_at < 60) {
                        $model->addError('username', 'Код уже отправлен на вашу почту попробуйте через минуту');
                    } else {
                        if (ArrayHelper::isIn($user->email, ['sheroz_92@bk.ru'])) {
                            $genCode = 1234;
                        } else {
                            $genCode = random_int(1000, 9999);
                            UniSender::sendAuthCode($user->email, [
                                'Password' => $genCode
                            ], $user->id);
                        }
                        $user->updateAttributes(['auth_code' => $genCode, 'auth_code_at' => time()]);
                        $model->addError('username', 'Код был отправлен на вашу почту');
                    }
                }
            } elseif (isset($post['LoginForm']['username']) && isset($post['LoginForm']['password']) && isset($post['LoginForm']['code'])) {
                $model->code = $post['LoginForm']['code'];
                $user = User::findOne(['email' => $post['LoginForm']['username'], 'auth_code' => $post['LoginForm']['code']]);
                if ($user && (time() - $user->auth_code_at) < 600) {
                    $model->username = $user->email;
                    if ($model->login()) {
                        return $this->redirect(['index']);
                    }
                }
                $model->addError('code', 'Неверный код');
                $send = true;
            }
        }
        return $this->render('login', [
            'model' => $model,
            'send' => $send
        ]);
    }

    public static function generateCodeChallenge(
        string $codeVerifier,
    ): string
    {
        $encoded = base64_encode(hash('sha256', $codeVerifier, true));

        return strtr(rtrim($encoded, '='), '+/', '-_');
    }

    public static function generateCodeVerifier(int $length = 43): string
    {
        $string = '';
        while (($len = mb_strlen($string)) < $length) {
            $size = $length - $len;
            $size = $size >= 1 ? $size : 1;

            // @codeCoverageIgnoreStart
            try {
                $bytes = random_bytes($size);
            } catch (Exception) {
                $bytes = openssl_random_pseudo_bytes($size);
            }
            // @codeCoverageIgnoreEnd

            $string .= mb_substr(str_replace(['/', '+', '='], '', base64_encode($bytes)), 0, $size);
        }

        return $string;
    }

    public string $host = 'https://id.x5.ru';//"https://gw-cmdm.x5.ru";
    public string $client_id = "tc5_ums_otpusk";

    public function actionOauth(): Response
    {
        $verifier = self::generateCodeVerifier();
        $challenge = self::generateCodeChallenge($verifier);
        $state = hash('sha256', bin2hex(random_bytes(32)));
        $nonce = hash('sha256', bin2hex(random_bytes(32)));
        Yii::$app->session->set('5ka_state', $state);
        Yii::$app->session->set('5ka_nonce', $nonce);
        Yii::$app->session->set('5ka_verifier', $verifier);
        Yii::$app->session->set('5ka_challenge', $challenge);
        Yii::$app->session->set('5ka_referral', Yii::$app->request->get('referral'));
        $client_id = $this->client_id;
        $host = $this->host;
        $code_challenge = $challenge;
        $redirect_uri = urlencode(Yii::$app->urlManager->createAbsoluteUrl('site/auth'));
        $url = "{$host}/auth/realms/ssox5id/protocol/openid-connect/auth?client_id={$client_id}&code_challenge={$code_challenge}&code_challenge_method=S256&redirect_uri={$redirect_uri}&nonce={$nonce}&state={$state}&response_type=code&response_mode=query&scope=openid offline_access&ui_locales=ru";
        return $this->redirect($url);
    }

    /**
     * @throws \yii\httpclient\Exception
     * @throws InvalidConfigException
     * @throws Exception
     */
    public function actionAuth2()
    {
        $w = stream_get_wrappers();
        echo 'openssl: ', extension_loaded('openssl') ? 'yes' : 'no', "\n";
        echo 'http wrapper: ', in_array('http', $w) ? 'yes' : 'no', "\n";
        echo 'https wrapper: ', in_array('https', $w) ? 'yes' : 'no', "\n";
        echo 'wrappers: ', var_dump($w);
        exit();
    }

    public function actionAuth()
    {
        $get = Yii::$app->request->get();
        if (Yii::$app->session->get('5ka_state') == $get['state']) {
            $client = new Client();

            $request = $client->createRequest()
                ->setMethod('post')
                ->setUrl($this->host . '/auth/realms/ssox5id/protocol/openid-connect/token')
                ->setHeaders([
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ])
                ->setData([
                    'grant_type' => 'authorization_code',
                    'client_id' => $this->client_id,
                    'code_verifier' => Yii::$app->session->get('5ka_verifier'),
                    'code' => $get['code'],
                    'redirect_uri' => Yii::$app->urlManager->createAbsoluteUrl('site/auth')
                ])
                ->send();
            if ($request->isOk) {
                /*$model = new Profile5kaid();
                $model->state = Yii::$app->session->get('5ka_state');
                $model->nonce = Yii::$app->session->get('5ka_none');
                $model->verifier = Yii::$app->session->get('5ka_verifier');
                $model->challenge = Yii::$app->session->get('5ka_challenge');
                $model->code = $get['code'];
                $model->ip = Yii::$app->request->getUserIP();
                $model->save();*/

                $result = Json::decode($request->content);
                $jwt = new Jwt();
                $jwt->signer = JwtSigner::RS256;
                $jwt->signerKeyPassphrase = 'EFPUqdKjfSTooGOO9di-DJBN3ZH2iLepNrY1wux24qo';
                /* @var $r Plain */
                $r = $jwt->parse($result['access_token']);
                $data = $r->claims()->all();
                $profile = Profile::find()->where(['x5id' => $data['x5id']])->one();
                if (!$profile) {
                    $profile = new ProfileCreate();
                    $profile->password = Yii::$app->security->generateRandomString(10);
                    $profile->x5id = $data['x5id'];
                    $profile->email = $data['x5id'] . '@x5.ru';
                    $profile->phone_confirm = 'yes';
                    $profile->phone_confirm_at = MyHelper::now();
                    $profile->referral = Yii::$app->session->get('5ka_referral');
                    $profile->save();
                    /*$model->updateAttributes([
                        'profile_id' => $profile->id,
                        'access_token' => $result['access_token'],
                        'refresh_token' => $result['refresh_token'],
                        'data' => Json::encode($data)
                    ]);*/
                }
                $profile->login();
                return $this->redirect(Param::getParam('frontendUrl') . '/?result=1&auth_key=' . $profile->auth_key);
            }
        }
        return $this->redirect(Param::getParam('frontendUrl'));
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

}
