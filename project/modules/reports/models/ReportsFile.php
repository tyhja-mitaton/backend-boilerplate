<?php

namespace app\modules\reports\models;

use app\modules\users\models\User;

/**
 * This is the model class for table "reports_file".
 *
 * @property int $id
 * @property string|null $file_name
 * @property int|null $template_id
 * @property int|null $user_id
 * @property int|null $queue_id
 * @property string $status
 * @property string|null $created_at
 *
 * @property ReportsTemplate $template
 * @property User $user
 * @property-read string $messageByStatus
 * @property-read string $fullPathFile
 */
class ReportsFile extends \yii\db\ActiveRecord
{

    /** @var string  */
    const STATUS_WAIT = 'wait';

    /** @var string  */
    const STATUS_PROCESSING = 'process';
    /** @var string  */
    const STATUS_DONE = 'done';
    /** @var string  */
    const STATUS_ERROR = 'error';

    /** @var array|string[]  */
    public static array $STATUS_LIST = [
        self::STATUS_WAIT => 'wait',
        self::STATUS_PROCESSING => 'process',
        self::STATUS_DONE => 'done',
        self::STATUS_ERROR => 'error',
    ];

    /** @var array|string[]  */
    public static array $STATUS_MESSAGE = [
        self::STATUS_WAIT => 'Запрос на создание файла принят. Ожидается начало обработки.',
        self::STATUS_PROCESSING => 'Файл обрабатывается. Пожалуйста, подождите завершения.',
        self::STATUS_DONE => 'Файл успешно создан и доступен для скачивания.',
        self::STATUS_ERROR => 'К сожалению, возникла ошибка при создании файла. Попробуйте ещё раз позже.',
    ];

    /** @var string  */
    public static string $PATH_FILE = '@app/html/uploads/temp/';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'reports_file';
    }

    public function init(): void
    {
        parent::init();
        $this->on(self::EVENT_BEFORE_DELETE, [$this, 'deleteFile']);
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['template_id'], 'required'],
            [['template_id', 'user_id', 'queue_id'], 'integer'],
            [['status'], 'string'],
            [['status'], 'default', 'value' => self::STATUS_WAIT],
            [['status'], 'in', 'range' => array_keys(self::$STATUS_LIST)],
            [['created_at'], 'safe'],
            [['file_name'], 'string', 'max' => 255],
            [
                ['template_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => ReportsTemplate::class,
                'targetAttribute' => ['template_id' => 'id']
            ],
            [
                ['user_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id']
            ],
        ];
    }

    /**
     * @return string
     */
    public function getMessageByStatus(): string
    {
        return self::$STATUS_MESSAGE[$this->status];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'file_name' => 'File Name',
            'template_id' => 'Template ID',
            'user_id' => 'User ID',
            'queue_id' => 'Queue ID',
            'status' => 'Status',
            'created_at' => 'Created At',
        ];
    }

    /**
     * @return string
     */
    public static function getFullPath(): string
    {
        return \Yii::getAlias(self::$PATH_FILE);
    }

    /**
     * @return string
     */
    public function getFullPathFile(): string
    {
        return self::getFullPath() . $this->file_name . '.csv';
    }

    public function isStatusDone(): bool
    {
        return $this->status == self::STATUS_DONE;
    }

    public function setStatusDone(): void
    {
        $this->status = self::STATUS_DONE;
    }

    public function isStatusError(): bool
    {
        return $this->status == self::STATUS_ERROR;
    }

    public function setStatusError(): void
    {
        $this->status = self::STATUS_ERROR;
    }

    public function isStatusProcessing(): bool
    {
        return $this->status == self::STATUS_PROCESSING;
    }

    public function setStatusProcessing(): void
    {
        $this->status = self::STATUS_PROCESSING;
    }

    public function isStatusWait(): bool
    {
        return $this->status == self::STATUS_WAIT;
    }

    public function setStatusWait(): void
    {
        $this->status = self::STATUS_WAIT;
    }

    /**
     * Gets query for [[Template]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTemplate(): \yii\db\ActiveQuery
    {
        return $this->hasOne(ReportsTemplate::class, ['id' => 'template_id']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser(): \yii\db\ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return void
     */
    public function deleteFile(): void
    {
        if (!empty($this->file_name) && file_exists($this->getFullPathFile())) {
            @unlink($this->getFullPathFile());
        }
    }
}
