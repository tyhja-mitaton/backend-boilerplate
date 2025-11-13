<?php

namespace app\modules\users\models;

use app\commands\RbacController;
use app\components\ActiveRecord;
use app\components\traits\FirstOrCreate;
use app\components\helpers\Password;
use Exception;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\helpers\ArrayHelper;
use yii\web\IdentityInterface;

/**
 * This is the model class for table "user".
 *
 * @property int $id
 * @property string $auth_key
 * @property string|null $status
 * @property string $role
 * @property int $auth_code
 * @property int $auth_code_at
 * @property string $created_at
 * @property-read null|string $authKey
 * @property-read array $userInfo
 * @property string $updated_at
 * @property string $email [varchar(255)]
 * @property string $phone [varchar(255)]
 * @property string $first_name [varchar(255)]
 * @property string $last_name [varchar(255)]
 * @property string $patronymic [varchar(255)]
 * @property string $password_crypt [varchar(255)]
 * @property-read bool|string $_password
 * @property string $password_hash
 */
class User extends ActiveRecord implements IdentityInterface
{
    use FirstOrCreate;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_NOACTIVE = 'noactive';

    public const STATUS_MAP = [
        self::STATUS_ACTIVE => 'Активный',
        self::STATUS_NOACTIVE => 'Не активный',
    ];

    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_MAP = [
        self::ROLE_ADMIN => 'Админ',
        self::ROLE_SUPERADMIN => 'Суперадмин',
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

    /**
     * @param $entity string
     * @return array
     */
    public static function generateMainRules(string $entity): array
    {
        $rules = [
            [
                'allow' => true,
                'actions' => ['template', 'options', 'filter'],
                'roles' => ['@'],
            ]
        ];
        $i = 1;
        if (ArrayHelper::keyExists($entity, RbacController::$entities)) {
            foreach (RbacController::$entities[$entity] as $rule => $role) {
                $rules[$i] = [
                    'allow' => true,
                    'actions' => [$rule],
                    'roles' => [$entity . '_' . $rule],
                ];
                if (ArrayHelper::keyExists('controller_permissions', $role)) {
                    $rules[$i]['roles'] = array_merge($rules[$i]['roles'], $role['controller_permissions']);
                }
                $i++;
            }
        }
        return $rules;
    }

    /**
     * @return string
     */
    public static function tableName(): string
    {
        return 'user';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [['id'], 'safe', 'on' => ['update', 'create', 'index']],
            [$this->attributes(), 'safe', 'on' => ['default', 'index']],
            [['email'], 'required'],
            [['email'], 'email'],
            [['created_at', 'updated_at'], 'safe'],
            [['role'], 'string', 'max' => 255],
            [['auth_key'], 'string'],
            [['status'], 'string', 'max' => 20],
            [['first_name', 'patronymic', 'last_name', 'email', 'phone', 'password_hash', 'password_crypt'], 'string', 'max' => 255],
            [['email'], 'unique'],
        ];
    }

    /**
     * @param bool $insert
     * @param array $changedAttributes
     * @throws Exception
     */
    public function afterSave($insert, $changedAttributes): void
    {
        $auth = Yii::$app->authManager;
        $role = false;
        if ($insert) {
            $role = $auth->getRole($this->role);
        } elseif (ArrayHelper::keyExists('role', $changedAttributes)) {
            $auth->revokeAll($this->id);
            $role = $auth->getRole($this->role);
        }
        if ($role) {
            $auth->assign($role, $this->id);
        }
        parent::afterSave($insert, $changedAttributes);
    }

    /**
     * @return bool|string
     */
    public function get_password(): bool|string
    {
        return Password::decrypt($this->password_crypt);
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'first_name' => 'Имя',
            'last_name' => 'Фамилия',
            'patronymic' => 'Отчество',
            'email' => 'Email',
            'phone' => 'Телефон',
            'status' => 'Статус',
            'role' => 'Роль',
            '_password' => 'Пароль',
            'password' => 'Пароль',
            'created_at' => 'Создан',
            'updated_at' => 'Изменен',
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
            "email" => [
                "type" => "string",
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
            "first_name" => [
                "type" => "string",
            ],
            "last_name" => [
                "type" => "string",
            ],
            "patronymic" => [
                "type" => "string",
            ],
            "phone" => [
                "type" => "string",
            ],
            "status" => [
                "type" => "array",
                "format" => "select",
            ],
            "role" => [
                "type" => "array",
                "format" => "select",
            ],
            "created_at" => [
                "type" => "string",
                "format" => "date",
                "creatable" => false,
                "updatable" => false
            ],
            "updated_at" => [
                "type" => "string",
                "format" => "date",
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }

    /**
     * @param array $more_fields
     * @return array
     */
    public function getUserInfo(array $more_fields = []): array
    {
        $fields = [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'role' => $this->role,
        ];
        foreach ($more_fields as $field) {
            $fields[$field] = $this->$field;
        }
        $permissions = [];
        foreach (Yii::$app->authManager->getPermissionsByUser($this->id) as $permission => $permissionData) {
            $permissions[$permission] = $permissionData->description;
        }
        $fields['permissions'] = $permissions;
        return $fields;
    }

    /**
     * Finds an identity by the given ID.
     * @param string|int $id the ID to be looked for
     * @return User|null the identity object that matches the given ID.
     * Null should be returned if such an identity cannot be found
     * or the identity is not in an active state (disabled, deleted, etc.)
     */
    public static function findIdentity($id): ?User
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
        try {
            $token = Yii::$app->jwt->getParser()->parse($token);

            if ($token->isExpired(new \DateTimeImmutable())) {
                return null;
            }
            $user = self::find()
                ->where(['auth_key' => $token->toString()])
                ->one();

            if ($user instanceof self) {
                return $user;
            }
        } catch (Exception $e) {
            Yii::error([$e->getMessage(), $e->getFile(), $e->getCode(), $e->getTraceAsString()]);
            return null;
        }

        return null;
    }


    /**
     * Returns an ID that can uniquely identify a user identity.
     * @return int an ID that uniquely identifies a user identity.
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Returns a key that can be used to check the validity of a given identity ID.
     *
     * The key should be unique for each individual user, and should be persistent
     * so that it can be used to check the validity of the user identity.
     *
     * The space of such keys should be big enough to defeat potential identity attacks.
     *
     * The returned key is used to validate session and auto-login (if [[User::enableAutoLogin]] is enabled).
     *
     * Make sure to invalidate earlier issued authKeys when you implement force user logout, password change and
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
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * @param string $password
     * @return bool
     */
    public function validatePassword(string $password): bool
    {
        //return Yii::$app->security->validatePassword($password, $this->password_hash);
        return Password::equals($this->password_hash, $password);
    }

    public function setNewPassword($new_password)
    {
        $this->password_hash = Password::hash($new_password);
        $this->password_crypt = Password::encrypt($new_password);
        $this->temp_password_hash = null;
        $this->temp_password_used = false;
        $this->temp_password_expires_at = null;
    }

}
