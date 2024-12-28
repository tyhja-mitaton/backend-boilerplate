<?php

namespace app\modules\reports\models\subparagraphs;

use app\components\interfaces\ReceiptRegionInterface;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\reports\models\ReportContent;
use app\modules\reports\models\ReportForm;
use DateTime;
use yii\helpers\VarDumper;
use yii\web\ServerErrorHttpException;
use yii\widgets\ActiveField;
use yii\widgets\ActiveForm;

abstract class AbstractSubParagraph
{

    public const TYPE_GROUP_REPORT_PARTICIPANTS = 'participants';
    public const TYPE_GROUP_REPORT_RECEIPTS = 'receipts';
    public const TYPE_GROUP_REPORT_TEST_GAME = 'game';

    public const TYPE_GROUP_FORM_PARTICIPANTS = 'participants';
    public const TYPE_GROUP_FORM_RECEIPTS_PRODUCTS = 'receipts_products';
    public const TYPE_GROUP_FORM_TEST_GAME = 'test_game';
    public const TYPE_GROUP_FORM_PRIZES = 'prizes';
    public const TYPE_GROUP_FORM_GEO = 'geo';


    /** @var null|string Группа в которую входит в отчете  */
    public static ?string $groupAttributeInReport = null;

    /** @var null|string Группа в которую входит в форме  */
    public static ?string $groupAttributeInForm = null;

    /** @var bool Перезаписывать ли данные пройденных дней при обновлении данных  */
    public bool $rewrite = false;

    /** @var array  */
    public static array $nameReportGroups = [
        self::TYPE_GROUP_REPORT_RECEIPTS => 'ЧЕКИ',
        self::TYPE_GROUP_REPORT_TEST_GAME => 'ИГРА',
        self::TYPE_GROUP_REPORT_PARTICIPANTS => 'УЧАСТНИКИ',
    ];

    public static array $nameFormGroups = [
        self::TYPE_GROUP_FORM_PARTICIPANTS => 'УЧАСТНИКИ',
        self::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS => 'ЧЕКИ И ПРОДУКТЫ',
        self::TYPE_GROUP_FORM_TEST_GAME => 'ТЕСТ-ИГРА',
        self::TYPE_GROUP_FORM_PRIZES => 'ПРИЗЫ',
        self::TYPE_GROUP_FORM_GEO => 'ГЕО'
    ];

    /**
     * @return string|null
     */
    public function getTypeReport(): ?string
    {
        return static::$groupAttributeInReport;
    }

    /** Получить заголовок для отчета
     * @return string|null
     */
    abstract public static function getLabelAttribute(): string|null;

    /** Получить атрибут
     * @return string
     */
    abstract public static function getAttribute(): string;

    /** Получить правила валидации для формы
     * @return array
     */
    abstract public static function getValidationRules(): array;

    /** Получить заголовок для подпункта
     * @param string $subAttribute
     * @return string|null
     */
    abstract public function getLabelSubAttribute(string $subAttribute): string|null;



    /** Получить рассчитанное значение для отчета
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array|int|null
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    abstract public function getValueAttribute($startDateTime, $endDateTime, $value = null): array|int|null;

    /** Обновить данные в отчете
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    abstract public function updateValueAttribute($startDateTime, $endDateTime, $value = null): void;

    /** Получить поле формы
     * @param ActiveForm $form
     * @param ReportForm $report
     * @return ActiveField|mixed
     */
    abstract public static function getFieldForm(ActiveForm $form, ReportForm $report): mixed;

    /**
     * @param string $startDateTime
     * @param string $endDateTime
     * @param string|null $subAttribute
     * @return ReportContent|null
     */
    protected function findReportContent(string $startDateTime, string $endDateTime, string $subAttribute = null) : ReportContent|null
    {
        /** @var  $content ReportContent|null */
        $content = ReportContent::find()
            ->andWhere(['attribute' => static::getAttribute(), 'start' => $startDateTime, 'end' => $endDateTime])
            ->andWhere(['sub_attribute' => $subAttribute])->limit(1)->one();

        return $content;
    }

    /**
     * @param ReportContent $model
     * @param $value
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    protected function saveValue(ReportContent $model, $value): void
    {
        $model->value = empty($value) ? 0 : $value;
        $model->finish = $this->datePassed($model->end);
        if (!$model->save()) {
            throw new ServerErrorHttpException('Error saving ReportContent. Attribute: ' . $model->attribute
                . '; Period: ' . $model->start . ' - ' . $model->end . '; SubAttribute: ' . $model->sub_attribute
                . '; Error: ' . VarDumper::dumpAsString($model->getErrors()));
        }
    }

    /**
     * @param string $date
     * @return bool
     * @throws \DateMalformedStringException
     */
    protected function datePassed(string $date): bool
    {
        $now = new DateTime();
        $dateTime = date('Y-m-d 23:59:59', strtotime($date));
        return $now > new DateTime($dateTime);
    }

    /**
     * @param string $date
     * @param string|null $subAttribute
     * @return ReportContent|null
     * @throws \DateMalformedStringException
     */
    protected function getReportContent(string $startDateTime, string $endDateTime, string $subAttribute = null): ReportContent|null
    {
        $model = $this->findReportContent($startDateTime, $endDateTime, $subAttribute);
        if ($model) {
            if (($model->finish && $this->rewrite) || !$model->finish) {
                $model->finish = false;
                return $model;
            } else {
                return null;
            }
        }

        return $this->createReportContent($startDateTime, $endDateTime, $subAttribute);
    }

    /**
     * @param string $attribute
     * @param string $date
     * @param string|null $subAttribute
     * @return ReportContent
     * @throws \DateMalformedStringException
     */
    protected function createReportContent(string $startDateTime, string $endDateTime, string $subAttribute = null): ReportContent
    {
        return new ReportContent([
            'attribute' => static::getAttribute(),
            'start' => $startDateTime,
            'end' => $endDateTime,
            'sub_attribute' => $subAttribute,
            'finish' => $this->datePassed($endDateTime)
        ]);
    }

    /**
     * @param string|null $alias
     * @return \yii\db\ActiveQuery
     */
    protected function getLimitCreatedProfileByDate(string $alias = null): \yii\db\ActiveQuery
    {
        $query = Profile::find()->select([!empty($alias) ? $alias . '.id' : 'id']);
        if (!empty($alias)) {
            $query->alias($alias);
        }
        $query->andWhere([
            '>',
            !empty ($alias) ? $alias . '.created_at' : 'created_at',
            PrizeDistribution::LIMIT_DATE_CREATE_PROFILE]);

        return $query;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    protected function getRowReceiptParticipantByRegion($startDateTime, $endDateTime): array
    {
        $result = [];
        foreach (ReceiptRegionInterface::REGION_NAMES as $ids) {
            if (empty($ids)) {
                continue;
            }
            if (is_array($ids)) {
                $subAttribute = implode(',', $ids);
            } else {
                $subAttribute = $ids;
            }
            if (!in_array(static::getAttribute(), ['participants_by_region', 'receipt_by_region'])) {
                throw new ServerErrorHttpException('Unknown attribute: ' . self::getAttribute());
            }
            $model = $this->findReportContent($startDateTime, $endDateTime, $subAttribute);
            $result[$subAttribute] = $model?->value;
        }

        return $result;
    }

    /**
     * @param $subAttribute
     * @return string
     */
    protected function getLabelReceiptParticipantsByRegion($subAttribute): string
    {
        foreach (ReceiptRegionInterface::REGION_NAMES as $name => $ids) {
            if (empty($ids)) {
                continue;
            }
            if (is_array($ids)) {
                $value = implode(',', $ids);
            } else {
                $value = $ids;
            }
            if ($subAttribute == $value) {
                return $name;
            }
        }
        return 'Неопределенный регион';
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @param $attribute
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    protected function receiptParticipantByRegion($startDateTime, $endDateTime): void
    {
        foreach (ReceiptRegionInterface::REGION_NAMES as $ids) {
            if (empty($ids)) {
                continue;
            }
            if (is_array($ids)) {
                $subAttribute = implode(',', $ids);
            } else {
                $subAttribute = $ids;
            }
            if (!in_array(static::getAttribute(), ['participants_by_region', 'receipt_by_region'])) {
                throw new ServerErrorHttpException('Unknown attribute: ' . self::getAttribute());
            }
            $model = $this->getReportContent($startDateTime, $endDateTime, $subAttribute);
            if ($model) {
                if (static::getAttribute() == 'participants_by_region') {
                    $query = Profile::find()
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->andWhere(['in', 'receipt_region', $ids]);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'profile.id', $this->getLimitCreatedProfileByDate()]);
                    }
                } else {
                    $query = Receipt::find()
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->andWhere(['in', 'region', $ids]);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                    }
                }
                $this->saveValue($model, $query->count());
            }
        }
    }

    /**
     * @return bool
     */
    protected function isNeedAddLimitCreateProfile(): bool
    {
        return !empty(PrizeDistribution::LIMIT_DATE_CREATE_PROFILE);
    }

}