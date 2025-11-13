<?php

namespace app\modules\profiles\models;

use app\components\ActiveQueryForTransaction;
use app\components\ActiveRecord;
use app\components\graylog\GrayLogger;
use app\components\helpers\Password;
use app\components\interfaces\GenderInterface;
use app\components\interfaces\LangInterface;
use app\components\interfaces\ReceiptRegionInterface;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\components\UniSender;
use app\modules\bots\models\bot\Telegram;
use app\modules\bots\models\BotTelegram;
use app\modules\feedbacks\models\Feedback;
use app\modules\game\models\Game;
use app\modules\logs\models\Log;
use app\modules\mails\models\Mail;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\orders\models\Order;
use app\modules\orders\models\OrderHistory;
use app\modules\prizes\models\Prize;
use app\modules\profiles\jobs\RegisterEmailJob;
use app\modules\profiles\jobs\ResendPasswordEmailJob;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptHistory;
use app\modules\receipts\models\ReceiptProduct;
use DateTime;
use DateTimeImmutable;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Longman\TelegramBot\Entities\ServerResponse;
use sizeg\jwt\Jwt;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\IdentityInterface;

/**
 * This is the model class for table "profile".
 *
 * @property int $id
 * @property string $auth_key
 * @property string|null $status
 * @property string $created_at
 * @property-read null|string $authKey
 * @property string $updated_at
 * @property string $email [varchar(255)]
 * @property string $phone [varchar(255)]
 * @property string $first_name [varchar(255)]
 * @property string $last_name [varchar(255)]
 * @property string $patronymic [varchar(255)]
 * @property string $password_crypt [varchar(255)]
 * @property-read bool|string $_password
 * @property-read bool|string $_tempPassword
 * @property string $password_hash
 * @property string $gender [varchar(7)]
 * @property string $birthday [date]
 * @property string $city [varchar(100)]
 * @property string $region [varchar(100)]
 * @property string $country [varchar(100)]
 * @property string $address
 * @property string $fingerprint
 * @property int $receipt_region
 * @property string $receipt_region_type
 * @property string $agree_rules [varchar(3)]
 * @property string $agree_pd [varchar(3)]
 * @property string $agree_other [varchar(3)]
 * @property string $agree_subscribe [varchar(3)]
 * @property string $reg_bot [varchar(3)]
 * @property int $telegram_id [bigint(20)]
 * @property int $x5id [bigint(20)]
 * @property string $lang [varchar(3)]
 * @property string $avatar [varchar(255)]
 * @property string $hash [varchar(32)]
 * @property string $promocode [varchar(8)]
 * @property string $referral [varchar(8)]
 * @property string $phone_confirm [varchar(3)]
 * @property string $phone_confirm_at [datetime]
 * @property string $email_confirm [varchar(3)]
 * @property string $email_confirm_at [datetime]
 * @property string $ip [varchar(100)]
 * @property-read Prize[] $prizes
 * @property-read string $secretEmail
 * @property-read Receipt|ActiveQuery $receipts
 * @property-read string $secretPhone
 * @property string $about
 * @property string $ya_id [varchar(255)]
 * @property string $delivery_fullname [varchar(255)]
 * @property string $delivery_phone [varchar(255)]
 * @property string $delivery_region [varchar(255)]
 * @property string $delivery_city [varchar(255)]
 * @property string $delivery_street [varchar(255)]
 * @property string $delivery_home [varchar(255)]
 * @property string $delivery_bilding [varchar(255)]
 * @property string $delivery_structure [varchar(255)]
 * @property string $delivery_flat [varchar(255)]
 * @property string $delivery_index [varchar(255)]
 * @property string $delivery_agree [varchar(3)]
 * @property string $ya_date [date]
 * @property int $ya_is_new_user [int(1)]
 * @property int $ya_visit_duration [int(11)]
 * @property int $ya_bounce [int(1)]
 * @property string $ya_goals_id
 * @property string $ya_first_traffic_source [varchar(255)]
 * @property int $ya_device_category [int(3)]
 * @property int $ya_window_client_width [int(11)]
 * @property int $ya_window_client_height [int(11)]
 * @property string $receipt_fn [varchar(255)]
 * @property string $receipt_fd [varchar(255)]
 * @property string $receipt_fp [varchar(255)]
 * @property string $receipt_date [varchar(255)]
 * @property string $receipt_time [varchar(255)]
 * @property string $receipt_sum [varchar(255)]
 * @property string $soc_yandex [varchar(255)]
 * @property string $soc_vkontakte [varchar(255)]
 * @property string $soc_facebook [varchar(255)]
 * @property string $soc_odnoklassniki [varchar(255)]
 * @property string $soc_google [varchar(255)]
 * @property string $soc_mailru [varchar(255)]
 * @property string $soc_apple [varchar(255)]
 * @property string $finish [enum('yes', 'no')]
 * @property string $login [varchar(255)]
 * @property int $petcoin_count
 * @property int $correct_answers_count
 * @property bool $is_test_passed
 * @property int $suspended_count
 * @property string $temp_password_hash [varchar(255)]
 * @property string $temp_password_crypt [varchar(255)]
 * @property string $temp_password_expires_at [datetime]
 * @property bool $temp_password_used
 *
 * @property-read int $age
 *
 */
class Profile extends ActiveRecord implements IdentityInterface, GenderInterface, YesOrNoInterface, LangInterface, ReceiptRegionInterface
{
    use FirstOrCreate;

    //Время жизни токена 7 дней,
    public const AUTH_TOKEN_EXPIRE_TIME = 60 * 60 * 24 * 7;

    //Время жизни временного пароля 1 день
    public const TEMP_PASSWORD_EXPIRE_TIME = 60 * 60 * 24;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_NOACTIVE = 'noactive';
    public const STATUS_BAN = 'ban';

    public const STATUS_MAP = [
        self::STATUS_ACTIVE => 'Активный',
        self::STATUS_NOACTIVE => 'Не активный',
        self::STATUS_BAN => 'Забаненный',
    ];

    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                'value' => function () {
                    return date("Y-m-d H:i:s");
                },
            ],
        ];
    }

    public function load($data, $formName = null): bool
    {
        $load = parent::load($data, $formName);
        if ($this->phone) {
            $this->phone = preg_replace('/\D/', '', $this->phone);
        }
        return $load;
    }

    public function isStatusActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isStatusNoActive(): bool
    {
        return $this->status === self::STATUS_NOACTIVE;
    }

    public function isStatusBan(): bool
    {
        return $this->status === self::STATUS_BAN;
    }

    /**
     * @return string
     */
    public static function tableName(): string
    {
        return 'profile';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['phone'], 'match', 'pattern' => '/7+\d{10}$/'],
            [['email'], 'required'],
            [['email'], 'unique'],
            [['email'], 'email'],
        ];
    }

    public function getSecretEmail(): string
    {
        $partLen = mb_strlen(mb_stristr($this->email, '@', true));
        return $this->email[0] . '******' . mb_substr($this->email, $partLen - 1, strlen($this->email));
    }

    public function getSecretPhone(): string
    {
        return $this->phone ? "7XXXXXX" . substr($this->phone, strlen($this->phone) - 4, 4) : '7XXXXXXXXXX';
    }

    /**
     * @throws GuzzleException
     */
    public function sendRegisterEmailConfirm(): bool
    {
        Yii::$app->queue->push(new RegisterEmailJob(['profileId' => $this->id]));
        return true;
    }

    /**
     * @throws GuzzleException
     */
    public function sendResendPasswordEmail($recovery = false): bool
    {
        UniSender::sendMail($this->email, 'resendPasswordEmail', [
            'Name' => $this->first_name,
            'ActivationLink' => Url::home(true) . 'site/activate?hash=' . $this->hash
                . ($recovery ? '&recovery=1' : ''),
        ]);
        return true;
    }

    /**
     * @throws GuzzleException
     */
    public function sendTempPasswordEmail(): bool
    {
        $tempPassword = $this->_tempPassword;
        if (
            !empty($tempPassword)
            && !$this->temp_password_used
            && $this->temp_password_expires_at !== null
            && strtotime($this->temp_password_expires_at) >= time()
        ) {
            Yii::$app->queue->push(new ResendPasswordEmailJob(['profileId' => $this->id]));
            return true;
        }
        return false;
    }

    public function generatedTempPassword(): void
    {
        $password = Yii::$app->security->generateRandomString(10);
        if (!empty($password)) {
            $this->temp_password_hash = Password::hash($password);
            $this->temp_password_crypt = Password::encrypt($password);
            $this->temp_password_used = 0;
            $this->temp_password_expires_at = date('Y-m-d H:i:s', time() + self::TEMP_PASSWORD_EXPIRE_TIME);
            $this->updateAttributes([
                'temp_password_used',
                'temp_password_hash',
                'temp_password_crypt',
                'temp_password_expires_at']);
        }
    }

    /**
     * @throws Exception
     */
    public function authKeyForFront(): string
    {
        if (!$this->auth_key) {
            $this->login();
        }
        return $this->auth_key;
    }

    /**
     * @return bool|string
     */
    public function get_password(): bool|string
    {
        return Password::decrypt($this->password_crypt);
    }

    public function get_tempPassword(): bool|string
    {
        return Password::decrypt($this->temp_password_crypt);
    }

    /**
     * @return ActiveQuery|Prize[]
     */
    public function getPrizes(): ActiveQuery|array
    {
        return $this->hasMany(Prize::class, ['profile_id' => 'id']);
    }

    /**
     * @return ActiveQuery|Receipt[]
     */
    public function getReceipts(): ActiveQuery|array
    {
        return $this->hasMany(Receipt::class, ['profile_id' => 'id']);
    }

    public static function find(): ActiveQueryForTransaction
    {
        return Yii::createObject(ActiveQueryForTransaction::class, [get_called_class()]);
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'first_name' => 'ФИО',
            'last_name' => 'Фамилия',
            'patronymic' => 'Отчество',
            'email' => 'Email',
            'is_test_passed' => 'Тест пройден',
            'phone' => 'Телефон',
            'birthday' => 'День рождения',
            'gender' => 'Пол',
            'country' => 'Страна',
            'receipt_region' => 'Регион',
            'receipt_region_type' => 'Территория',
            'address' => 'Адрес',
            'fingerprint' => 'Фингерпринт',
            'region' => 'Регион',
            'city' => 'Город',
            '_password' => 'Пароль',
            'password' => 'Пароль',
            'status' => 'Статус',
            "agree_rules" => 'Согласие с правилами',
            "agree_pd" => 'Согласие на получение рекламной рассылки',
            "agree_other" => 'Мне исполнилось 18-лет',
            "agree_subscribe" => "Согласие на получение рассылки рекламного характера",
            "reg_bot" => 'Пришел с бота',
            "lang" => 'Язык',
            "telegram_id" => 'Телеграм ID',
            'created_at' => 'Создан',
            'updated_at' => 'Изменен',
            'promocode' => 'Промокод',
            'phone_confirm' => 'Подтвердил телефон',
            'phone_confirm_at' => 'Дата подтверждения телефона',
            'email_confirm' => 'Подтвердил Email',
            'email_confirm_at' => 'Дата подтверждения Email',
            'ip' => 'IP',
            'auth_key' => 'Токен',
            'about' => 'О тебе',
            'referral' => 'Реферрал',
            'ya_goals_id' => 'Я:Цели',
            'ya_date' => 'Я:Дата визита',
            'ya_id' => 'Я:ID пользователя',
            'ya_is_new_user' => 'Я:Новый пользователь',
            'ya_visit_duration' => 'Я:Время визита',
            'ya_bounce' => 'Я:Отказность',
            'ya_first_traffic_source' => 'Я:Источник трафика',
            'ya_device_category' => 'Я:Тип устройства',
            'ya_window_client_width' => 'Я:Ширина окна',
            'ya_window_client_height' => 'Я:Висота окна',
            'add_in_sending' => 'Добавить в рассылку',
            'avatar' => 'Скрин'
        ];
    }


    public static function entityFields(): array
    {
        return [
            "id" => [
                "title" => "ID",
                "type" => "integer",
                "format" => "int64",
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "status" => [
                "type" => "array",
                "format" => "select",
            ],
            "email" => [
                "type" => "string",
                "updatable" => true
            ],
            "password" => [
                "type" => "string",
                "table" => false,
                "viewable" => false,
                "exportable" => false,
            ],
            "_password" => [
                "type" => "string",
                "table" => false,
                "exportable" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "avatar" => [
                "type" => "string",
                "format" => "image",
            ],
            "first_name" => [
                "type" => "string",
                "editable" => true
            ],
            "phone" => [
                "type" => "string",
                "editable" => true
            ],
            "add_in_sending" => [
                "title" => "Добавить в рассылку",
                "type" => "string",
                "customValue" => true,
                "show" => function (self $model, $export = false) {
                    $sendingList = ArrayHelper::map(TelegramSending::find()->all(), 'id', 'title');
                    $form = Html::beginForm(['/mails/telegram-sending/add-profile', 'profileId' => $model->id], 'get', ['class' => 'form-inline']);
                    $form .= Html::dropDownList('id', false, $sendingList, ['class' => 'form-control form-control-sm ml-1 mb-1', 'prompt'=>'[No selected]']);
                    return $form . Html::submitButton("Добавить в рассылку", ['class' => 'btn btn-sm btn-primary ml-1 mb-1']) . Html::endForm();
                },
                "editable" => false,
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "fingerprint" => [
                "type" => "string",
            ],
            'receipt_region' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    if ($model->receipt_region) {
                        return $model->receipt_region . ' ' . (ArrayHelper::keyExists($model->receipt_region, ReceiptRegionInterface::REGION_MAP) ? ReceiptRegionInterface::REGION_MAP[$model->receipt_region] : '');
                    }
                    return $model->receipt_region;
                },
                "creatable" => false,
                "updatable" => false
            ],
            'receipt_region_type' => [
                "type" => "array",
                "format" => "select",
                "items" => self::REGION_TYPE_MAP,
            ],
            /*'reg_bot' => [
                "type" => "array",
                "format" => "select",
                "items" => [
                    'none' => 'Не определен',
                    'yes' => 'Да',
                    'no' => 'Нет',
                ],
            ],*/
            "city" => [
                "type" => "string",
            ],
            "agree_pd" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "agree_subscribe" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            'promocode' => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            'referral' => [
                "type" => "string",
                "creatable" => true,
                "updatable" => true,
                "editable" => true
            ],
            'phone_confirm' => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            'phone_confirm_at' => [
                "type" => "string",
                "format" => "date",
                "creatable" => false,
                "updatable" => false
            ],
            'email_confirm' => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            'email_confirm_at' => [
                "type" => "string",
                "format" => "date",
                "creatable" => false,
                "updatable" => false
            ],
            'ip' => [
                "type" => "string"
            ],
            "auth_key" => [
                "type" => "string",
                "export" => false,
                "table" => false,
                "creatable" => false,
                "updatable" => false
            ],
            'ya_goals_id' => [
                "type" => "string",
                "format" => "json-renderer"
            ],
            'ya_date' => [
                "type" => "string",
                "format" => "date",
                "creatable" => false,
                "updatable" => false
            ],
            'ya_id' => [
                'type' => 'integer'
            ],
            'ya_is_new_user' => [
                'type' => 'integer'
            ],
            'ya_visit_duration' => [
                'type' => 'integer'
            ],
            'ya_bounce' => [
                'type' => 'integer'
            ],
            'ya_first_traffic_source' => [
                'type' => 'string'
            ],
            'ya_device_category' => [
                'type' => 'string'
            ],
            'ya_window_client_width' => [
                'type' => 'integer'
            ],
            'ya_window_client_height' => [
                'type' => 'integer'
            ],
            "created_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            "updated_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }

    /**
     * @throws \yii\base\Exception
     */
    public function beforeSave($insert): bool
    {
        if ($this->isNewRecord) {
            $this->hash = md5($this->email . $this->_password . microtime() . uniqid('', true));
            $this->generatePromocode();
            $this->generateAuthKey();
        }
        return parent::beforeSave($insert);
    }

    private function generatePromocode(): void
    {
        do {
            $promocode = strtoupper(Yii::$app->security->generateRandomString(8));
            $exists = self::find()->where(['promocode' => $promocode])->exists();
        } while ($exists);

        $this->promocode = $promocode;
    }

    public function generateAuthKey(): void
    {
        /** @var $jwt Jwt */
        $jwt = Yii::$app->jwt;
        $signer = $jwt->getSigner();
        $key = $jwt->getSignerKey();
        $issueAt = new DateTimeImmutable();
        $expiresAt = new DateTimeImmutable(date('Y-m-d H:i:s', time() + static::AUTH_TOKEN_EXPIRE_TIME));
        $access_token = $jwt->getBuilder()
            ->issuedAt($issueAt)
            ->expiresAt($expiresAt)
            ->withClaim('id', $this->id)
            ->getToken($signer, $key)
            ->toString();
        $this->auth_key = $access_token;
    }

    /**
     * Finds an identity by the given ID.
     * @param string|int $id the ID to be looked for
     * @return Profile|null the identity object that matches the given ID.
     * Null should be returned if such an identity cannot be found
     * or the identity is not in an active state (disabled, deleted, etc.)
     */
    public static function findIdentity($id): ?Profile
    {
        return static::findOne($id);
    }

    /**
     * Finds an identity by the given token.
     * @param mixed $token the token to be looked for
     * @param mixed $type the type of the token. The value of this parameter depends on the implementation.
     * For example, [[\yii\filters\auth\HttpBearerAuth]] will set this parameter to be `yii\filters\auth\HttpBearerAuth`.
     * @return IdentityInterface|null the identity object that matches the given token.
     * Null should be returned if such an identity cannot be found
     * or the identity is not in an active state (disabled, deleted, etc.)
     */
    public static function findIdentityByAccessToken($token, $type = null): ?IdentityInterface
    {
        /** @var Jwt $jwt */
        $jwt = \Yii::$app->jwt;

        try {
            if (is_string($token)) {
                $token = $jwt->getParser()->parse($token);
            }

            $userId = $token->claims()->get('uid');
            $thash = $token->claims()->get('thash');

            $profile = self::find()
                ->where(['id' => (string)$userId])
                ->andWhere(['status' => self::STATUS_ACTIVE])
                ->one();
            if (
                $profile &&
                $thash &&
                $profile->token_hash &&
                hash_equals($profile->token_hash, hash('sha256', $thash))
            ) {
                return $profile;
            }

            return null;
        } catch (\Throwable $e) {
            \Yii::error([
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }


    /**
     * Returns an ID that can uniquely identify a profile identity.
     * @return int an ID that uniquely identifies a profile identity.
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Returns a key that can be used to check the validity of a given identity ID.
     *
     * The key should be unique for each individual profile, and should be persistent
     * so that it can be used to check the validity of the profile identity.
     *
     * The space of such keys should be big enough to defeat potential identity attacks.
     *
     * The returned key is used to validate session and auto-login (if [[Profile::enableAutoLogin]] is enabled).
     *
     * Make sure to invalidate earlier issued authKeys when you implement force profile logout, password change and
     * other scenarios, that require forceful access revocation for old sessions.
     *
     * @return string a key that is used to check the validity of a given identity ID.
     * @see validateAuthKey()
     */
    public function getAuthKey(): string
    {
        return $this->auth_key;
    }

    /**
     * Validates the given auth key.
     *
     * @param string $authKey the given auth key
     * @return bool whether the given auth key is valid.
     * @see getAuthKey()
     */
    public function validateAuthKey($authKey): bool
    {
        try {
            return (bool)Yii::$app->jwt->getParser()->parse($authKey);
        } catch (\Throwable $e) {
            Yii::error($e);
            return false;
        }
    }

    /**
     * @param string $password
     * @return bool
     */
    public function validatePassword(string $password): bool
    {
        if (Password::equals($this->password_hash, $password)) {
            return true;
        }

        if (
            $this->temp_password_hash
            && !$this->temp_password_used
            && $this->temp_password_expires_at !== null
            && strtotime($this->temp_password_expires_at) >= time()
            && Password::equals($this->temp_password_hash, $password)
        ) {
            $this->updateAttributes(['temp_password_used' => true]);
            return true;
        }

        return false;
    }

    /** Проверяет даже одноразовый использованный пароль для смены пароля
     * @param string $password
     * @return bool
     */
    public function validatePasswordForChange(string $password): bool
    {
        if (Password::equals($this->password_hash, $password)) {
            return true;
        }

        if (
            $this->temp_password_hash
            && $this->temp_password_expires_at !== null
            && strtotime($this->temp_password_expires_at) >= time()
            && Password::equals($this->temp_password_hash, $password)
        ) {
            return true;
        }

        return false;
    }

    /**
     * @throws Exception
     */
    public function login(): bool
    {
        if ($this->auth_key) {
            $token = Yii::$app->jwt->getParser()->parse($this->auth_key);
            if ($token && !$token->isExpired(new DateTimeImmutable())) {
                return true;
            }
        }
        $this->generateAuthKey();
        return true;
    }

    /**
     * @throws \yii\db\Exception
     */
    public function sendTelegramMessage($class, $text = '', $body = []): ServerResponse|bool
    {
        if ($this->telegram_id) {
            $telegram = new Telegram();
            $telegram->profile = $this;
            return (new $class($telegram))->execute($text);
        }
        return false;
    }

    /**
     * @param string $frontendHash
     * @return string
     */
    public function generateFingerprint(string $frontendHash = ''): string
    {
        $userAgent = Yii::$app->request->userAgent;
        $accept = Yii::$app->request->headers->get('Accept');
        $backandHash = md5($userAgent . $accept);

        try {
            //TODO Заменить на Yii::$app->request->userIP
            $dadataData = Yii::$app->dadata->client->iplocate(Yii::$app->request->userIP);
            $regionFiasId = (int)(str_replace('00000000000', '', $dadataData['data']['region_kladr_id']));
            $regionFiasId = $regionFiasId ? '_' . $regionFiasId : '';
        } catch (\Exception $e) {
            $regionFiasId = '';
        }

        return $frontendHash . "_" . $backandHash . $regionFiasId;
    }

    public function isAgreeOtherYes(): bool
    {
        return $this->agree_other === 'yes';
    }

    public function isAgreeRulesYes(): bool
    {
        return $this->agree_rules === 'yes';
    }

    public function isAgreeOtherAndRulesYes(): bool
    {
        return $this->isAgreeOtherYes() && $this->isAgreeRulesYes();
    }

    /**
     * @return int
     * @throws Exception
     */
    public function getAge(): int
    {
        if (empty($this->birthday)) {
            return 0;
        }
        $datetime1 = new DateTime($this->birthday);
        $datetime2 = new DateTime();
        $diff = $datetime1->diff($datetime2);
        return $diff->y;
    }

    /**
     * @param string $message
     * @param Profile $profile
     * @param string $category
     * @param array $params
     * @return void
     */
    public static function sendLog(string $message, Profile $profile, string $category, array $params = []): void
    {
        GrayLogger::action(
            $message,
            '',
            ArrayHelper::merge(['profile' => $profile->id], $params),
            $category
        );
    }

    /** Получить id не активных и забаненных профилей
     * @return array
     */
    public static function getProfileIdBanOrNotActive(): array
    {
        return self::getProfileIdBanOrNotActiveQuery()->column();
    }

    public static function getProfileIdBanOrNotActiveQuery(): ActiveQuery
    {
        return Profile::find()->select(['profile.id'])
            ->where(['profile.status' => [Profile::STATUS_NOACTIVE, Profile::STATUS_BAN]]);
    }

    public function rebind(Profile $profile): bool
    {
        if (!empty($this->telegram_id) || empty($profile->telegram_id)) {
            return false;
        }
        BotTelegram::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        Receipt::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        Feedback::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        Log::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        Mail::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        Prize::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        ReceiptHistory::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);
        ReceiptProduct::updateAll(['profile_id' => $this->id], ['profile_id' => $profile->id]);

        $telegramId = $profile->telegram_id;
        $profile->delete();
        $this->updateAttributes(['telegram_id' => $telegramId]);

        return true;
    }

    public function afterSave($insert, $changedAttributes)
    {
        if (array_key_exists('password_hash', $changedAttributes)) {
            ProfileRefreshToken::deleteAll(['profile_id' => $this->id]);
        }

        parent::afterSave($insert, $changedAttributes);
    }
}
