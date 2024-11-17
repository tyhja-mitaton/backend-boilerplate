<?php

namespace app\modules\reports\models;

use app\components\interfaces\ReceiptRegionInterface;
use app\modules\game\models\Game;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use app\modules\reports\jobs\ReportJob;
use DateInterval;
use DatePeriod;
use DateTime;
use InvalidArgumentException;
use yii\base\Model;
use yii\helpers\Json;
use yii\helpers\VarDumper;
use yii\web\ServerErrorHttpException;

class ReportService extends Model
{
    const SUB_TYPES = ['receipts', 'products', 'participants'];
    /**
     * @var string
     */
    public $queue = 'queue';

    /** @var bool  */
    public bool $rewrite = false;

    /** @var string[]  */
    public static $NAME_GROUPS = [
        'receipts' => 'ЧЕКИ',
        'game' => 'ИГРА',
        'participants' => 'УЧАСТНИКИ',
    ];

    /** @var string[]  */
    public static $ATTRIBUTE_BY_GROUPS = [
        'participants_by_region' => 'participants',
        'receipt_by_region' => 'participants',
        'total_unique_participants_1_receipt' => 'participants',
        'total_unique_participants' => 'participants',
        'registered_via_website' => 'participants',
        'registered_via_bot' => 'participants',
        'number_participants_registered_receipt' => 'participants',
        'reason_rejecting_check' => 'receipts',
        'total_receipts' => 'receipts',
        'total_receipts_approved' => 'receipts',
        'total_receipts_rejected' => 'receipts',
        'number_products_in_receipts' => 'receipts',
        'total_played_game' => 'game',
        'total_answered_correctly' => 'game',
    ];

    /** @var string[]  */
    public static $ATTRIBUTES_NAME = [
        'participants_by_region' => 'КОЛИЧЕСТВО УЧАСТНИКОВ ПО РЕГИОНАМ',
        'receipt_by_region' => 'КОЛИЧЕСТВО ЧЕКОВ ПО РЕГИОНАМ',
        'total_unique_participants_1_receipt' => 'Количество уникальных участников (один раз зарегистрировал валидный чек)',
        'total_unique_participants' => 'Количество уникальных участники',
        'registered_via_website' => 'Количество зарегистрированных участников через сайт',
        'registered_via_bot' => 'Количество зарегистрированных участников через бот',
        'total_receipts' => 'Количество всего чеков (принятые+отклонённые)',
        'total_receipts_approved' => 'Количество всего чеков (принятые)',
        'total_receipts_rejected' => 'Количество всего чеков (отклонённые)',
        'total_played_game' => 'Количество участников играющих в игру',
        'total_answered_correctly' => 'Количество участников игравшие в игру и ответили на вопрос правильно',
        'prizes_given_award' => 'КОЛИЧЕСТВО РАЗЫГРАННЫХ ПРИЗОВ',
        'split_by_products' => 'CПЛИТ ПО ПРОДУКТАМ',
        'split_geo_top_10' => 'Cплит по гео (топ 10) (чеки)',
        'number_products_in_receipts' => 'КОЛИЧЕСТВО ПРОДУКЦИИ В ЧЕКЕ',
        'reason_rejecting_check' => 'ПРИЧИНЫ ОТКЛОНЕНИЯ ЧЕКОВ',
        'number_participants_registered_receipt' => 'КОЛИЧЕСТВО УЧАСТНИКОВ, ЗАРЕГИСТРИРОВАВШИХ N ЧЕКОВ'
    ];

    /**
     * @param $templateReportId
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\base\InvalidConfigException
     */
    public function pushJob($templateReportId)
    {
        list($dateTimeStartPeriod, $dateTimeEndPeriod) = $this->getAccountPeriod();

        \Yii::$app->get($this->queue)->push(new ReportJob([
            'templateID' => $templateReportId,
            'startPeriod' => $dateTimeStartPeriod,
            'endPeriod' => $dateTimeEndPeriod
        ]));
    }

    /**
     * @param $templateID
     * @param $startPeriod
     * @param $endPeriod
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     */
    public function generateReport($templateID, $startPeriod, $endPeriod): void
    {
        $template = $this->getReportsTemplate($templateID);
        $dates = $this->getDatesInRange(new DateTime($startPeriod), new DateTime($endPeriod));
        $periods = $template->content['periods'];
        foreach ($template->content as $attribute => $value) {
            if ($attribute === 'periods') {
                continue;
            }
            foreach ($dates as $date) {
                $this->processAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
            }
            //TODO Убрать из массива периодов те что еще не прошли. Оставить только те что прошли либо крайняя дата равна текущей дате
            foreach ($periods as $period) {
                $this->processAttribute($attribute, $value, $period['start'] . ' 00:00:00', $period['end'] . ' 23:59:59');
            }
        }
    }


    public function getColumns($templateID): array
    {
        $template = $this->getReportsTemplate($templateID);
        list($dateTimeStartPeriod, $dateTimeEndPeriod) = $this->getAccountPeriod();
        $dates = $this->getDatesInRange(new DateTime($dateTimeStartPeriod), new DateTime($dateTimeEndPeriod));
        $periods = $template->content['periods'];
        $periodsGroupDates = [];
        foreach ($periods as $period) {
            if (isset($periodsGroupDates[$period['end']])) {
                $periodsGroupDates[$period['end']][] = $period;
            } else {
                $periodsGroupDates[$period['end']] = [$period];
            }
        }
        $columns = [['label' => '', 'value' => 'name'],];
        foreach ($dates as $date) {
            $columns[] = [
                'label' => $date,
                'value' => $date
            ];
            if (isset($periodsGroupDates[$date])) {
                foreach ($periodsGroupDates[$date] as $period) {
                    $columns[] = [
                        'label' => $period['name'] . ' ' . $period['start'] . ' - ' . $period['end'],
                        'value' => $period['start'] . ':' . $period['end']
                    ];
                }
                unset($periodsGroupDates[$date]);
            }
        }
        foreach ($periodsGroupDates as $periods) {
            foreach ($periods as $period) {
                $columns[] = [
                    'label' => $period['name'] . ' ' . $period['start'] . ' - ' . $period['end'],
                    'value' => $period['start'] . ':' . $period['end']
                ];
            }
        }


        return $columns;
    }

    /**
     * @param $templateID
     * @return array
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     */
    private function getArrayContent(ReportsTemplate $template): array
    {
        list($dateTimeStartPeriod, $dateTimeEndPeriod) = $this->getAccountPeriod();
        $dates = $this->getDatesInRange(new DateTime($dateTimeStartPeriod), new DateTime($dateTimeEndPeriod));
        $periods = $template->content['periods'];
        $content = [];
        foreach ($template->content as $attribute => $value) {
            if ($attribute === 'periods') {
                continue;
            }

            $dataAttr = [];

            foreach ($dates as $date) {
                $dataAttr[$date] = $this->getContentAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
            }

            foreach ($periods as $period) {
                $periodAttr = $this->getContentAttribute($attribute, $value, $period['start'] . ' 00:00:00', $period['end'] . ' 23:59:59');
                $periodKey = $period['start'] . ':' . $period['end'];
                $dataAttr[$periodKey] = $periodAttr;
            }

            $content[$attribute] = $dataAttr;
        }

        return $content;
    }

    public function getArrayRows($templateID)
    {
        $template = $this->getReportsTemplate($templateID);
        $data = $this->getArrayContent($template);
        $columns = $this->getColumns($templateID);
        $groupsByAttribute = [];
        $rows = [];
        $property = [];
        foreach ($data as $attribute => $item) {
            if (isset(self::$ATTRIBUTE_BY_GROUPS[$attribute])) {
                $groupsByAttribute[self::$ATTRIBUTE_BY_GROUPS[$attribute]][] = $attribute;
            }
            foreach ($item as $date => $value) {
                if (is_array($value)) {
                    foreach ($value as $subAttribute => $subValue) {
                        if (!isset($property[$subAttribute])) {
                            $property[$subAttribute]['name'] = $this->getLabelSubAttribute($attribute, $subAttribute);
                        }
                        $property[$subAttribute][$date] = $subValue;
                    }
                } else {
                    if (!isset($property[$attribute])) {
                        $property[$attribute]['name'] = self::$ATTRIBUTES_NAME[$attribute];
                    }
                    $property[$attribute][$date] = $value;
                }
            }
        }

        print_r($groupsByAttribute); exit;
        foreach ($groupsByAttribute as $group => $attributes) {
            $rows[] = $this->getEmptyRowGroup(self::$NAME_GROUPS[$group], $columns);
            foreach ($attributes as $date => $item) {
                if (is_array($item)) {
                    foreach ($item as $subAttribute => $value) {

                    }
                }
            }
        }
        print_r($data);
    }


    /**
     * @param string $name
     * @param array $columns
     * @return array
     */
    private function getEmptyRowGroup(string $name, array $columns): array
    {
        $row = [];
        foreach ($columns as $column) {
            if ($column['value'] === 'name') {
                $row['name'] = $name;
            } else {
                $row[$column['value']] = '';
            }
        }

        return $row;
    }


    private function getLabelSubAttribute($attribute, $subAttribute): string|null
    {
        return match ($attribute) {
            'participants_by_region' => $this->getLabelReceiptParticipantsByRegion($subAttribute),
            'receipt_by_region' => $this->getLabelReceiptParticipantsByRegion($subAttribute),
            'prizes_given_award' => $this->getLabelPrizesGivenAward($subAttribute),
            'split_by_products' => $this->getLabelSplitByProducts($subAttribute),
            'split_geo_top_10' => $subAttribute,
            'number_products_in_receipts' => $this->getLabelNumberProductsInReceipts($attribute, $subAttribute),
            'number_participants_registered_receipt' => $this->getLabelNumberParticipantsRegisteredReceipt($attribute, $subAttribute),
            'reason_rejecting_check' => $this->getLabelReasonRejectingCheck($attribute, $subAttribute),
            default => throw new InvalidArgumentException("Unknown attribute: $attribute"),
        };
    }

    private function getContentAttribute($attribute, $value, $startDateTime, $endDateTime): array|int|null
    {
        return match ($attribute) {
            'participants_by_region' => $this->getDataParticipantsByRegion($startDateTime, $endDateTime),
            'receipt_by_region' => $this->getDataReceiptByRegion($startDateTime, $endDateTime),
            'total_unique_participants_1_receipt' => $this->getDataTotalUniqueParticipants1Receipt($startDateTime, $endDateTime),
            'total_unique_participants' => $this->getDataTotalUniqueParticipants($startDateTime, $endDateTime),
            'registered_via_website' => $this->getDataRegisteredViaWebsite($startDateTime, $endDateTime),
            'registered_via_bot' => $this->getDataRegisteredViaBot($startDateTime, $endDateTime),
            'total_receipts' => $this->getDataTotalReceipts($startDateTime, $endDateTime),
            'total_receipts_approved' => $this->getDataTotalReceiptsApproved($startDateTime, $endDateTime),
            'total_receipts_rejected' => $this->getDataTotalReceiptsRejected($startDateTime, $endDateTime),
            'total_played_game' => $this->getDataTotalPlayedGame($startDateTime, $endDateTime),
            'total_answered_correctly' => $this->getDataTotalAnsweredCorrectly($startDateTime, $endDateTime),
            'prizes_given_award' => $this->getDataPrizesGivenAward($value, $startDateTime, $endDateTime),
            'split_by_products' => $this->getDataSplitByProducts($value, $startDateTime, $endDateTime),
            'split_geo_top_10' => $this->getDataSplitGeoTop10($startDateTime, $endDateTime),
            'number_products_in_receipts' => $this->getDataNumberProductsInReceipts($value, $startDateTime, $endDateTime),
            'number_participants_registered_receipt' => $this->getDataNumberParticipantsRegisteredReceipt($value, $startDateTime, $endDateTime),
            'reason_rejecting_check' => $this->getDataReasonRejectingCheck($value, $startDateTime, $endDateTime),
            default => throw new InvalidArgumentException("Unknown attribute: $attribute"),
        };
    }

    /**
     * @param $attribute
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function processAttribute($attribute, $value, $startDateTime, $endDateTime): void
    {
        match ($attribute) {
            'participants_by_region' => $this->participantsByRegion($startDateTime, $endDateTime),
            'receipt_by_region' => $this->receiptByRegion($startDateTime, $endDateTime),
            'total_unique_participants_1_receipt' => $this->totalUniqueParticipants1Receipt($startDateTime, $endDateTime),
            'total_unique_participants' => $this->totalUniqueParticipants($startDateTime, $endDateTime),
            'registered_via_website' => $this->registeredViaWebsite($startDateTime, $endDateTime),
            'registered_via_bot' => $this->registeredViaBot($startDateTime, $endDateTime),
            'total_receipts' => $this->totalReceipts($startDateTime, $endDateTime),
            'total_receipts_approved' => $this->totalReceiptsApproved($startDateTime, $endDateTime),
            'total_receipts_rejected' => $this->totalReceiptsRejected($startDateTime, $endDateTime),
            'total_played_game' => $this->totalPlayedGame($startDateTime, $endDateTime),
            'total_answered_correctly' => $this->totalAnsweredCorrectly($startDateTime, $endDateTime),
            'prizes_given_award' => $this->prizesGivenAward($value, $startDateTime, $endDateTime),
            'split_by_products' => $this->splitByProducts($value, $startDateTime, $endDateTime),
            'split_geo_top_10' => $this->splitGeoTop10($startDateTime, $endDateTime),
            'number_products_in_receipts' => $this->numberProductsInReceipts($value, $startDateTime, $endDateTime),
            'number_participants_registered_receipt' => $this->numberParticipantsRegisteredReceipt($value, $startDateTime, $endDateTime),
            'reason_rejecting_check' => $this->reasonRejectingCheck($value, $startDateTime, $endDateTime),
            default => throw new InvalidArgumentException("Unknown attribute: $attribute"),
        };
    }

    /**
     * @return array|\yii\db\ActiveRecord[]
     */
    public function getGeoTop10ByReceipts(): array
    {
        return Receipt::find()
            ->select(['city', 'count(id) as count'])
            ->andWhere(['status' => Receipt::STATUS_APPROVED])
            ->groupBy('city')
            ->orderBy('count desc')
            ->limit(10)
            ->asArray()
            ->all();
    }

    /**
     * @param $templateID
     * @return ReportsTemplate
     * @throws ServerErrorHttpException
     */
    public function getReportsTemplate($templateID): ReportsTemplate
    {
        $template = ReportsTemplate::findOne($templateID);
        if ($template === null) {
            throw new ServerErrorHttpException('Template not found');
        }
        return $template;
    }

    /**
     * @return array
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     */
    private function getAccountPeriod(): array
    {
        $reportStartDateTime = Param::getParam('reportStartDateTime');
        if ($reportStartDateTime === false) {
            $reportStartDateTime = Param::getParam('promoStartDateTime');
            if ($reportStartDateTime === false) {
                throw new ServerErrorHttpException('You must fill in the parameters promoStartDateTime or reportStartDateTime');
            }
        }

        $reportEndDateTime = Param::getParam('reportEndDateTime');
        if ($reportEndDateTime === false) {
            $reportEndDateTime = Param::getParam('promoFinishDateTime');
            if ($reportEndDateTime === false) {
                throw new ServerErrorHttpException('You must fill in the parameters promoFinishDateTime or reportEndDateTime');
            }
        }

        $dateTimeEndPeriod = new \DateTime($reportEndDateTime);
        $dateTimeStartPeriod = new \DateTime($reportStartDateTime);
        $currentDateTime = new \DateTime();

        if ($dateTimeStartPeriod > $dateTimeEndPeriod) {
            throw new ServerErrorHttpException('The report start date must be less than the report end date');
        }

        if ($dateTimeEndPeriod > $currentDateTime) {
            $endPeriod = $currentDateTime->format('Y-m-d 23:59:59');
        } else {
            if ($dateTimeEndPeriod->format('H:i:s') === '00:00:00') {
                $dateTimeEndPeriod->modify('-1 minute');
            }
            $endPeriod = $dateTimeEndPeriod->format('Y-m-d H:i:s');
        }
        return [$dateTimeStartPeriod->format('Y-m-d H:i:s'), $endPeriod];
    }

    /**
     * @param $value
     * @return bool
     */
    private function checkBooleanValue($value): bool
    {
        return !empty($value) && $value !== '0';
    }

    /**
     * @param $value
     * @return bool
     */
    private function checkArrayValue($value): bool
    {
        return is_array($value) && !empty($value);
    }

    /**
     * @param string $attribute
     * @param string $date
     * @param string|null $subAttribute
     * @return ReportContent|null
     * @throws \DateMalformedStringException
     */
    private function getReportContent(string $attribute, string $startDateTime, string $endDateTime, string $subAttribute = null): ReportContent|null
    {
        $model = $this->findReportContent($attribute, $startDateTime, $endDateTime, $subAttribute);
        if ($model) {
            if (($model->finish && $this->rewrite) || !$model->finish) {
                $model->finish = false;
                return $model;
            } else {
                return null;
            }
        } else {
            return $this->createReportContent($attribute, $startDateTime, $endDateTime, $subAttribute);
        }
    }

    /**
     * @param string $attribute
     * @param string $startDateTime
     * @param string $endDateTime
     * @param string|null $subAttribute
     * @return ReportContent|null
     */
    private function findReportContent(string $attribute, string $startDateTime, string $endDateTime, string $subAttribute = null) : ReportContent|null
    {
        /** @var  $content ReportContent|null */
        $content = ReportContent::find()
            ->andWhere(['attribute' => $attribute, 'start' => $startDateTime, 'end' => $endDateTime])
            ->andWhere(['sub_attribute' => $subAttribute])->limit(1)->one();

        return $content;
    }

    /**
     * @param string $attribute
     * @param string $date
     * @param string|null $subAttribute
     * @return ReportContent
     * @throws \DateMalformedStringException
     */
    private function createReportContent(string $attribute, string $startDateTime, string $endDateTime, string $subAttribute = null): ReportContent
    {
        return new ReportContent([
            'attribute' => $attribute,
            'start' => $startDateTime,
            'end' => $endDateTime,
            'sub_attribute' => $subAttribute,
            'finish' => $this->datePassed($endDateTime)
        ]);
    }

    /**
     * @param ReportContent $model
     * @param $value
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function saveValue(ReportContent $model, $value): void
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
    private function datePassed(string $date): bool
    {
        $now = new DateTime();
        $dateTime = date('Y-m-d 23:59:59', strtotime($date));
        return $now > new DateTime($dateTime);
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function participantsByRegion($startDateTime, $endDateTime): void
    {
        $this->receiptParticipantByRegion($startDateTime, $endDateTime, 'participants_by_region');
    }

    private function getDataParticipantsByRegion($startDateTime, $endDateTime): array
    {
        return $this->getRowReceiptParticipantByRegion($startDateTime, $endDateTime, 'participants_by_region');
    }

    /**
     * @param $subAttribute
     * @return string
     */
    private function getLabelReceiptParticipantsByRegion($subAttribute): string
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
    private function receiptParticipantByRegion($startDateTime, $endDateTime, $attribute): void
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
            if (!in_array($attribute, ['participants_by_region', 'receipt_by_region'])) {
                throw new ServerErrorHttpException('Unknown attribute: ' . $attribute);
            }
            $model = $this->getReportContent($attribute, $startDateTime, $endDateTime, $subAttribute);
            if ($model) {
                if ($attribute == 'participants_by_region') {
                    $value = Profile::find()
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->andWhere(['in', 'receipt_region', $ids])->count();
                } else {
                    $value = Receipt::find()
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->andWhere(['in', 'region', $ids])->count();
                }
                $this->saveValue($model, $value);
            }
        }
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
    private function getRowReceiptParticipantByRegion($startDateTime, $endDateTime, $attribute): array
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
            if (!in_array($attribute, ['participants_by_region', 'receipt_by_region'])) {
                throw new ServerErrorHttpException('Unknown attribute: ' . $attribute);
            }
            $model = $this->findReportContent($attribute, $startDateTime, $endDateTime, $subAttribute);
            $result[$subAttribute] = $model?->value;
        }

        return $result;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     */
    private function receiptByRegion($startDateTime, $endDateTime): void
    {
        $this->receiptParticipantByRegion($startDateTime, $endDateTime, 'receipt_by_region');
    }

    private function getDataReceiptByRegion($startDateTime, $endDateTime): array
    {
        return $this->getRowReceiptParticipantByRegion($startDateTime, $endDateTime, 'receipt_by_region');
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalUniqueParticipants1Receipt($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_unique_participants_1_receipt', $startDateTime, $endDateTime);
        if ($model) {
            $value = Profile::find()
                ->joinWith('receipts receipt')
                ->where('receipt.id IS NOT NULL')
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['receipt.status' => Receipt::STATUS_APPROVED])
                ->groupBy('profile.id')->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalUniqueParticipants1Receipt($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_unique_participants_1_receipt', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalUniqueParticipants($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_unique_participants', $startDateTime, $endDateTime);
        if ($model) {
            $value = Profile::find()
                ->where(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->groupBy('profile.id')->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalUniqueParticipants($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_unique_participants', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function registeredViaWebsite($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('registered_via_website', $startDateTime, $endDateTime);
        if ($model) {
            $value = Profile::find()
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['reg_bot' => 'no'])
                ->groupBy('profile.id')->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataRegisteredViaWebsite($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('registered_via_website', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function registeredViaBot($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('registered_via_bot', $startDateTime, $endDateTime);
        if ($model) {
            $value = Profile::find()
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['reg_bot' => 'yes'])
                ->groupBy('profile.id')->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataRegisteredViaBot($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('registered_via_bot', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalReceipts($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_receipts', $startDateTime, $endDateTime);
        if ($model) {
            $value = Receipt::find()
                ->where(['between', 'created_at', $startDateTime, $endDateTime])->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalReceipts($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_receipts', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalReceiptsApproved($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_receipts_approved', $startDateTime, $endDateTime);
        if ($model) {
            $value = Receipt::find()
                ->where(['in', 'status', [Receipt::STATUS_APPROVED]])
                ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalReceiptsApproved($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_receipts_approved', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalReceiptsRejected($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_receipts_rejected', $startDateTime, $endDateTime);
        if ($model) {
            $value = Receipt::find()
                ->where(['in', 'status', [Receipt::STATUS_REJECTED]])
                ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])->count();
            $this->saveValue($model, $value);
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalReceiptsRejected($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_receipts_rejected', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalPlayedGame($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_played_game', $startDateTime, $endDateTime);
        if ($model) {
            $allProfiles = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->groupBy('profile_id')
                ->column();
            $this->saveValue($model, count($allProfiles));
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalPlayedGame($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_played_game', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function totalAnsweredCorrectly($startDateTime, $endDateTime): void
    {
        $model = $this->getReportContent('total_answered_correctly', $startDateTime, $endDateTime);
        if ($model) {
            $allProfiles = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->groupBy(['profile_id'])
                ->column();
            $incorrectAnswerProfiles = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->andWhere(['is_correct_answer' => 0])
                ->groupBy(['profile_id'])
                ->column();
            $value = count($allProfiles) - count($incorrectAnswerProfiles);
            $this->saveValue($model, $value);
        }

    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return int|null
     */
    private function getDataTotalAnsweredCorrectly($startDateTime, $endDateTime): int|null
    {
        $model = $this->findReportContent('total_answered_correctly', $startDateTime, $endDateTime);
        return $model?->value;
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function prizesGivenAward($value, $startDateTime, $endDateTime): void
    {
        if (!empty($value)) {
            foreach ($value as $item) {
                $model = $this->getReportContent('prizes_given_award', $startDateTime, $endDateTime, $item);
                if ($model) {
                    $value = Prize::find()
                        ->where(['status' => Prize::STATUS_APPROVED])
                        ->andWhere(['type' => $item])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->count();
                    $this->saveValue($model, $value);
                }
            }
        }
    }

    /**
     * @param $subAttribute
     * @return string
     */
    private function getLabelPrizesGivenAward($subAttribute): string
    {
        return Prize::TYPE_MAP[$subAttribute] ?? 'Не определенный приз';
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     */
    private function getDataPrizesGivenAward($value, $startDateTime, $endDateTime): array
    {
        $result = [];
        if (!empty($value)) {
            foreach ($value as $item) {
                $model = $this->findReportContent('prizes_given_award', $startDateTime, $endDateTime, $item);
                $result[$item] = $model?->value;
            }
        }
        return $result;
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function splitByProducts($value, $startDateTime, $endDateTime): void
    {
        if (!empty($value)) {
            foreach ($value as $item) {
                foreach (self::SUB_TYPES as $type) {
                    $subAttribute = $type . '_' . $item;
                    $model = $this->getReportContent('split_by_products', $startDateTime, $endDateTime, $subAttribute);
                    if ($model) {
                        $value = match ($type) {
                            'receipts' => Receipt::find()
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $item])
                                ->count(),
                            'products' => ReceiptProduct::find()
                                ->alias('product')
                                ->leftJoin('receipt_pattern pattern', 'pattern.id = product.pattern_id')
                                ->leftJoin('receipt receipt', 'receipt.id = product.receipt_id')
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere(['pattern.group' => $item])
                                ->sum('product.quantity'),
                            'participants' => Receipt::find()
                                ->select(['receipt.profile_id'])
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $item])
                                ->groupBy('receipt.profile_id')->count()
                        };

                        $this->saveValue($model, $value);
                    }
                }
            }
        }
    }

    /**
     * @param $subAttribute
     * @return string
     */
    private function getLabelSplitByProducts($subAttribute): string
    {
        $key = str_replace(self::SUB_TYPES, '', (string)$subAttribute, $type);
        $key = str_replace('_', '', $key);
        return ReceiptPattern::GROUP_MAP[$key] ?? 'Не определенная группа';
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     * @throws \DateMalformedStringException
     */
    private function getDataSplitByProducts($value, $startDateTime, $endDateTime): array
    {
        $result = [];
        if (!empty($value)) {
            foreach ($value as $item) {
                foreach (self::SUB_TYPES as $type) {
                    $subAttribute = $type . '_' . $item;
                    $model = $this->findReportContent('split_by_products', $startDateTime, $endDateTime, $subAttribute);
                    $result[$subAttribute] = $model?->value;
                }
            }
        }
        return $result;
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function splitGeoTop10($startDateTime, $endDateTime): void
    {
        foreach ($this->getGeoTop10ByReceipts() as $geo) {
            $city = $geo['city'];
            $modelAmount = $this->getReportContent('split_geo_top_10', $startDateTime, $endDateTime, 'amt-' . $city);
            $modelPercent = $this->getReportContent('split_geo_top_10', $startDateTime, $endDateTime, 'pct-' . $city);
            if ($modelAmount || $modelPercent) {
                $countForCity = Receipt::find()
                    ->where(['status' => Receipt::STATUS_APPROVED])
                    ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                    ->andWhere(['city' => $city])
                    ->count();
                if ($modelAmount) {
                    $this->saveValue($modelAmount, $countForCity);
                }
                if ($modelPercent) {
                    $totalCount = Receipt::find()
                        ->where(['status' => Receipt::STATUS_APPROVED])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->count();
                    $percentValue = $totalCount == 0 ? 0 : round($countForCity / $totalCount * 100);
                    $this->saveValue($modelPercent, $percentValue);
                }
            }
        }
    }

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     */
    private function getDataSplitGeoTop10($startDateTime, $endDateTime): array
    {
        $result = [];
        foreach ($this->getGeoTop10ByReceipts() as $geo) {
            $city = $geo['city'];
            $modelAmount = $this->findReportContent('split_geo_top_10', $startDateTime, $endDateTime, 'amt-' . $city);
            $modelPercent = $this->findReportContent('split_geo_top_10', $startDateTime, $endDateTime, 'pct-' . $city);
            $value = null;
            if ($modelAmount && $modelPercent) {
                $value = $modelAmount->value . '(' . $modelPercent->value . '%)';
            }
            $result[$city] = $value;
        }
        return $result;
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function numberProductsInReceipts($value, $startDateTime, $endDateTime): void
    {
        if (!empty($value)) {
            $numbers = array_map('intval', explode(',', $value));
            foreach ($numbers as $number) {
                $model = $this->getReportContent('number_products_in_receipts', $startDateTime, $endDateTime, $number);
                if ($model) {
                    $value = Receipt::find()
                        ->alias('r')
                        ->andWhere(['between', 'r.created_at', $startDateTime, $endDateTime])
                        ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                        ->andWhere('(SELECT SUM(product.quantity) FROM receipt_product product WHERE product.receipt_id = r.id AND product.pattern_id IS NOT NULL GROUP BY product.receipt_id) = ' . $number)
                        ->count();
                    $this->saveValue($model, $value);
                }
            }
        }
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     */
    private function getDataNumberProductsInReceipts($value, $startDateTime, $endDateTime): array
    {
        $result = [];
        if (!empty($value)) {
            $numbers = array_map('intval', explode(',', $value));
            foreach ($numbers as $number) {
                $model = $this->findReportContent('number_products_in_receipts', $startDateTime, $endDateTime, $number);
                $result[$number] = $model?->value;
            }
        }
        return $result;
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function numberParticipantsRegisteredReceipt($value, $startDateTime, $endDateTime): void
    {
        if (!empty($value)) {
            $parts = explode(',', $value);
            foreach ($parts as $part) {
                $operator = '=';
                if (preg_match('/^(>=|<=|>|<)(\d+)$/', $part, $matches)) {
                    $operator = $matches[1];
                    $number = (int)$matches[2];
                } elseif (preg_match('/^\d+$/', $part)) {
                    $number = (int)$part;
                } else {
                    throw new ServerErrorHttpException("Некорректное значение: $part в строке $value");
                }
                $model = $this->getReportContent('number_participants_registered_receipt', $startDateTime, $endDateTime, $part);
                if ($model) {
                    $value = Receipt::find()
                        ->select('profile_id')
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->groupBy('profile_id')->having('count(*)  ' . $operator . $number)->count();
                    $this->saveValue($model, $value);
                }
            }
        }
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     */
    private function getDataNumberParticipantsRegisteredReceipt($value, $startDateTime, $endDateTime): array
    {
        $result = [];
        if (!empty($value)) {
            $parts = explode(',', $value);
            foreach ($parts as $part) {
                $model = $this->findReportContent('number_participants_registered_receipt', $startDateTime, $endDateTime, $part);
                $result[$part] = $model?->value;
            }
        }
        return $result;
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
    private function reasonRejectingCheck($value, $startDateTime, $endDateTime): void
    {
        if (!empty($value)) {
            foreach ($value as $item) {
                $model = $this->getReportContent('reason_rejecting_check', $startDateTime, $endDateTime, $item);
                if ($model) {
                    $value = Receipt::find()
                        ->where(['reject_reason' => $item, 'status' => Receipt::STATUS_REJECTED])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])->count();
                    $this->saveValue($model, $value);
                }
            }
        }
    }

    /**
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     */
    private function getDataReasonRejectingCheck($value, $startDateTime, $endDateTime): array
    {
        $result = [];
        if (!empty($value)) {
            foreach ($value as $item) {
                $model = $this->findReportContent('reason_rejecting_check', $startDateTime, $endDateTime, $item);
                $result[$item] = $model?->value;
            }
        }
        return $result;
    }



    private function getDatesInRange(DateTime $startDate, DateTime $endDate): array
    {
        $dates = [];
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($startDate, $interval, $endDate, DatePeriod::INCLUDE_END_DATE);
        foreach ($period as $date) {
            $dates[] = $date->format('Y-m-d');
        }
        return $dates;
    }
}