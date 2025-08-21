<?php

namespace app\modules\reports\models;

use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use app\modules\reports\models\subparagraphs\NumberParticipantsRegisteredReceipt;
use app\modules\reports\models\subparagraphs\NumberProductsInReceipts;
use app\modules\reports\models\subparagraphs\ParticipantsByRegion;
use app\modules\reports\models\subparagraphs\ParticipantsRegistered;
use app\modules\reports\models\subparagraphs\ParticipantsStartBot;
use app\modules\reports\models\subparagraphs\PetcoinsByProfile;
use app\modules\reports\models\subparagraphs\PrizesGivenAward;
use app\modules\reports\models\subparagraphs\ReasonRejectingCheck;
use app\modules\reports\models\subparagraphs\ReceiptByRegion;
use app\modules\reports\models\subparagraphs\RegisteredViaBot;
use app\modules\reports\models\subparagraphs\RegisteredViaWebsite;
use app\modules\reports\models\subparagraphs\SplitByProducts;
use app\modules\reports\models\subparagraphs\SplitGeoTop10;
use app\modules\reports\models\subparagraphs\TotalAnsweredCorrectly;
use app\modules\reports\models\subparagraphs\TotalPlayedGame;
use app\modules\reports\models\subparagraphs\TotalPurchases;
use app\modules\reports\models\subparagraphs\TotalPurchasesApproved;
use app\modules\reports\models\subparagraphs\TotalPurchasesChecking;
use app\modules\reports\models\subparagraphs\TotalReceipts;
use app\modules\reports\models\subparagraphs\TotalReceiptsApproved;
use app\modules\reports\models\subparagraphs\TotalReceiptsRejected;
use app\modules\reports\models\subparagraphs\TotalReceiptTestPassed;
use app\modules\reports\models\subparagraphs\TotalTestPassed;
use app\modules\reports\models\subparagraphs\TotalUniqueParticipants;
use app\modules\reports\models\subparagraphs\TotalUniqueParticipantsOneReceipt;
use app\modules\reports\models\subparagraphs\TotalUniqueParticipantsOneReceiptOrPurchase;
use yii\di\Instance;
use yii\helpers\ArrayHelper;
use yii\helpers\Inflector;
use yii\helpers\Json;

/**
 * This is the model class for table "reports_template".
 *
 * @property int $id
 * @property string $name
 * @property array|string $content
 * @property int $created_at Дата создания
 * @property int $updated_at Дата обновления
 * @property bool $auto_updated Автоматическая обновление
 * @property string $status Статус
 * @property string $generated_at Дата генерации
 * @property-read string $statusName Имя статуса
 * @property-read ReportsFile[] $reportsFiles Файлы
 * @property-read ReportsFile|null $readyFile Готовый файл
 * @property-read ReportsFile[] $readyFiles Готовые файлы
 * @property-read ReportsFile[] $outdatedFiles Устаревшие файлы
 */
class ReportsTemplate extends \yii\db\ActiveRecord
{

    /** @var string  */
    const STATUS_WAITING = 'waiting';

    /** @var string  */
    const STATUS_PROCESSING = 'processing';

    /** @var string  */
    const STATUS_COMPLETED = 'completed';

    /** @var string  */
    const STATUS_ERROR = 'error';

    /** @var string[]  */
    const SUBPARAGRAPHS = [
        ParticipantsByRegion::class,
        ReceiptByRegion::class,
        ParticipantsStartBot::class,
        ParticipantsRegistered::class,
        TotalUniqueParticipantsOneReceiptOrPurchase::class,
        TotalUniqueParticipantsOneReceipt::class,
        TotalUniqueParticipants::class,
//        RegisteredViaBot::class,
        TotalReceipts::class,
        TotalReceiptsApproved::class,
        TotalReceiptsRejected::class,
        TotalPurchases::class,
        TotalPurchasesApproved::class,
        TotalPurchasesChecking::class,
        PrizesGivenAward::class,
        SplitByProducts::class,
        SplitGeoTop10::class,
        NumberProductsInReceipts::class,
        NumberParticipantsRegisteredReceipt::class,
        ReasonRejectingCheck::class,
    ];


    /** @var string[]  */
    public static array $STATUS_MAP = [
        self::STATUS_WAITING => 'Ожидает обработки',
        self::STATUS_PROCESSING => 'Обрабатывается',
        self::STATUS_COMPLETED => 'Обработан',
        self::STATUS_ERROR => 'Ошибка'
    ];
    /**
     * @var mixed|null
     */
    public static array $STATUS_MESSAGE = [
        self::STATUS_WAITING => 'Отчёт добавлен в очередь. Ожидается начало обработки.',
        self::STATUS_PROCESSING => 'Отчёт обрабатывается. Это может занять некоторое время.',
        self::STATUS_COMPLETED => 'Отчёт обработан. Необходимо обновить страницу.',
        self::STATUS_ERROR => 'Произошла ошибка при обработке отчёта.'
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'reports_template';
    }

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();
        $this->on(self::EVENT_AFTER_FIND, [$this, 'decodeContent']);
        $this->on(self::EVENT_BEFORE_INSERT, [$this, 'encodeContent']);
        $this->on(self::EVENT_BEFORE_UPDATE, [$this, 'encodeContent']);
        $this->on(self::EVENT_AFTER_INSERT, [$this, 'decodeContent']);
        $this->on(self::EVENT_AFTER_UPDATE, [$this, 'decodeContent']);
    }

    /**
     * @inheritdoc
     */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => 'yii\behaviors\TimestampBehavior',
            ]
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['content'], 'safe'],
            [['created_at', 'updated_at'], 'integer'],
            ['generated_at', 'date', 'format' => 'php:Y-m-d H:i:s'],
            [['auto_updated'], 'boolean'],
            [['auto_updated'], 'default', 'value' => false],
            [['name', 'status'], 'string', 'max' => 255],
            ['status', 'in', 'range' => array_keys(self::$STATUS_MAP)],
            ['status', 'default', 'value' => self::STATUS_WAITING],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'content' => 'Content',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
            'auto_updated' => 'Автоматическое обновление',
            'status' => 'Статус',
            'generated_at' => 'Дата обновления',
        ];
    }

    /**
     * @return string
     */
    public function getStatusName(): string
    {
        if (!isset(self::$STATUS_MAP[$this->status])) {
            throw new \Exception('Unknown status: ' . $this->status);
        }
        return self::$STATUS_MAP[$this->status];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getReportsFiles(): \yii\db\ActiveQuery
    {
        return $this->hasMany(ReportsFile::class, ['template_id' => 'id']);
    }

    /**
     * @param array $toArray
     * @return void
     */
    public function setParamsReport(array $toArray): void
    {
        $this->content = $toArray;
    }

    public function setWaitingStatus(): void
    {
        $this->status = self::STATUS_WAITING;
    }

    public function setProcessingStatus(): void
    {
        $this->status = self::STATUS_PROCESSING;
    }

    public function setCompletedStatus(): void
    {
        $this->status = self::STATUS_COMPLETED;
    }

    public function setErrorStatus(): void
    {
        $this->status = self::STATUS_ERROR;
    }

    /**
     * @return void
     */
    public function setDateTimeGenerated(): void
    {
        $this->generated_at = date('Y-m-d H:i:s');
    }

    /**
     * @return bool
     */
    public function isStatusComplete(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * @return mixed
     */
    public function getMessageByStatus(): string
    {
        return self::$STATUS_MESSAGE[$this->status];
    }

    /**
     * @return bool
     */
    public function isReadyFileFound(): bool
    {
        return $this->getQueryReadyFiles()->exists();
    }

    /**
     * @return ReportsFile[]|null
     * @throws \yii\base\InvalidConfigException
     */
    public function getReadyFiles(): array
    {
        return $this->getQueryReadyFiles()->all();
    }

    /**
     * @return ReportsFile|null
     */
    public function getReadyFile(): ?ReportsFile
    {
        /** @var ReportsFile|null $file */
        $file = $this->getQueryReadyFiles()->orderBy(['created_at' => SORT_DESC])->limit(1)->one();
        return $file;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getQueryReadyFiles(): \yii\db\ActiveQuery
    {
        return $this->getReportsFiles()->andWhere(['>=', 'created_at', $this->generated_at]);
    }

    /**
     * @return ReportsFile[]|null
     * @throws \yii\base\InvalidConfigException
     */
    public function getOutdatedFiles(): array
    {
        return $this->getReportsFiles()->andWhere(['<', 'created_at', $this->generated_at])->all();
    }

    /**
     * @param $attribute
     * @param bool $rewrite Перезаписывать ли значение пройденных дней
     * @return AbstractSubParagraph|null
     * @throws \yii\base\InvalidConfigException
     */
    public static function getInstanceByAttribute($attribute, bool $rewrite): mixed
    {
        foreach (self::SUBPARAGRAPHS as $subparagraph) { /** @var AbstractSubParagraph $subparagraph */
            $object = Instance::ensure($subparagraph, AbstractSubParagraph::class);
            $object->rewrite = $rewrite;
            if ($subparagraph::getAttribute() === $attribute || $subparagraph::getAttribute() === lcfirst(Inflector::camelize($attribute))) {
                return $object;
            }
        }
        return null;
    }

    /**
     * @return array
     * @throws \yii\base\InvalidConfigException
     */
    public static function getArrayAttributes(): array
    {
        $attributes = [];
        foreach (self::SUBPARAGRAPHS as $subparagraph) { /** @var AbstractSubParagraph $subparagraph */
            $attributes[$subparagraph::getAttribute()] = null;
        }
        return $attributes;
    }

    /**
     * @return array
     * @throws \yii\base\InvalidConfigException
     */
    public static function getArrayLabels(): array
    {
        $labels = [];
        foreach (self::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            $labels[$subparagraph::getAttribute()] = $subparagraph::getLabelAttribute();
        }
        return $labels;
    }

    /**
     * @return array
     */
    public static function getArrayValidationRules(): array
    {
        $rules = [];
        foreach (self::SUBPARAGRAPHS as $subparagraph) { /** @var AbstractSubParagraph $subparagraph */
            $rules = ArrayHelper::merge($rules, $subparagraph::getValidationRules());
        }
        return $rules;

    }

    /**
     * @return void
     * @throws \Throwable
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\db\StaleObjectException
     */
    public function deleteOutdatedFiles(): void
    {
        foreach ($this->getOutdatedFiles() as $file) { /** @var ReportsFile $file */
            $file->delete();
        }
    }

    /**
     * @return void
     */
    protected function encodeContent(): void
    {
        if (!empty($this->content) && is_array($this->content)) {
            $this->content = Json::encode($this->content);
        }else {
            $this->content = '';
        }
    }

    /**
     * @return void
     */
    protected function decodeContent(): void
    {
        if (!empty($this->content) && is_string($this->content)) {
            $this->content = Json::decode($this->content);
        } else {
            $this->content = [];
        }
    }
}
