<?php

namespace app\modules\reports\models;

use app\components\interfaces\ReceiptRegionInterface;
use app\modules\game\models\Game;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use app\modules\reports\jobs\FileJob;
use app\modules\reports\jobs\ReportJob;
use DateInterval;
use DatePeriod;
use DateTime;
use InvalidArgumentException;
use Yii;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\helpers\VarDumper;
use yii\web\ServerErrorHttpException;

class ReportService extends Model
{

    /** @var string[]  */
    const SUB_TYPES = [
        'receipts' => 'Чеки',
        'products' => 'Продукты',
        'participants' => 'Участники',
    ];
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

    private string|null $startTotal = null;
    private string|null $endTotal = null;
    private array $excludeDates = [];

    /**
     * @param $templateReportId
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\base\InvalidConfigException
     */
    public function pushJob($templateReportId): void
    {
        \Yii::$app->get($this->queue)
            ->push(new ReportJob(['templateID' => $templateReportId, 'rewrite' => $this->rewrite]));
    }

    /**
     * @param $templateReportId
     * @return ReportsFile
     * @throws ServerErrorHttpException
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\db\Exception
     */
    public function pushFileJob($templateReportId): ReportsFile
    {
        $file = new ReportsFile([
            'template_id' => $templateReportId,
            'user_id' => \Yii::$app->user->id,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        if (!$file->save()) {
            throw new ServerErrorHttpException('Error saving file. Error: ' . VarDumper::dumpAsString($file->getErrors()));
        }
        $queueID = \Yii::$app->get($this->queue)
            ->push(new FileJob(['fileId' => $file->id]));
        $file->updateAttributes(['queue_id' => $queueID]);

        return $file;
    }

    /**
     * @param ReportsFile $reportFile
     * @return string|null
     * @throws ServerErrorHttpException
     * @throws \DateMalformedPeriodStringException
     * @throws \DateMalformedStringException
     * @throws \Throwable
     * @throws \yii\base\Exception
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\db\Exception
     * @throws \yii\db\StaleObjectException
     */
    public function generateFile(ReportsFile $reportFile): ?string
    {
        try {
            $model = self::getReportsTemplate($reportFile->template_id);
            $rows = $this->getArrayRows($reportFile->template_id);
            $columns = $this->getColumns($reportFile->template_id);
            $model->deleteOutdatedFiles();

            $reportFile->setStatusProcessing();
            $reportFile->save(false);
            if (!empty($rows)) {
                $filename = preg_replace('/[^a-z\d]/ui', '', 'report_' . $model->id) . '_' . date('YmdHis') . '_' . Yii::$app->security->generateRandomString(10);
                $reportFile->updateAttributes(['file_name' => $filename]);
                $fp = fopen(Yii::getAlias('@app') . '/html/uploads/temp/' . $filename . '.csv', 'wb');
                fwrite($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($fp, ArrayHelper::getColumn($columns, 'label'), ';');

                foreach ($rows as $row) {
                    $fileRows = [];
                    foreach ($row as $value) {
                        $fileRows[] = $value;
                    }
                    fputcsv($fp, $fileRows, ';');
                }
                fclose($fp);
                $reportFile->setStatusDone();
                $reportFile->save(false);
                return $filename;
            }
            $reportFile->setStatusError();
            $reportFile->save(false);
            return null;
        } catch (\Exception $e) {
            $reportFile->setStatusError();
            $reportFile->save(false);
            throw $e;
        }

    }

    /**
     * @param $templateID
     * @param $startPeriod
     * @param $endPeriod
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     */
    public function generateReport($templateID): void
    {
        list($startPeriod, $endPeriod) = $this->getAccountPeriod();
        $template = self::getReportsTemplate($templateID);
        $template->setProcessingStatus();
        $template->save();
        try {
            $dates = [];
            $periods = $this->getSortedPeriods($template->content['periods']);
            if (empty($periods)) {
                $dates = $this->getDatesInRange(new DateTime($startPeriod), new DateTime($endPeriod), true);
            }
            foreach ($template->content as $attribute => $value) {
                if ($attribute === 'periods') {
                    continue;
                }
                $this->startTotal = null;
                $this->endTotal = null;
                $this->excludeDates = [];
                foreach ($dates as $date) {
                    $this->setStartTotal($date);
                    $this->setEndTotal($date);
                    $this->processAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
                }
                foreach ($periods as $period) {
                    if ($this->isDateComeOrPassed($period['start'])) {
                        $dates = $this->getDatesInRange(new DateTime($period['start']), new DateTime($period['end']), true);
                        foreach ($dates as $date) {
                            if ($this->isExcludeDate($date)) {
                                continue;
                            }
                            $this->setExcludeDate($date);
                            $this->setStartTotal($date);
                            $this->setEndTotal($date);
                            $this->processAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
                        }
                        $this->processAttribute($attribute, $value, $period['start'] . ' 00:00:00', $period['end'] . ' 23:59:59');
                    }
                }
                if (strtotime($this->startTotal) < strtotime($this->endTotal)) {
                    if (empty($periods) || count($periods)  > 1) {
                        $this->processAttribute($attribute, $value, $this->startTotal . ' 00:00:00', $this->endTotal . ' 23:59:59');
                    }
                }
            }
            $template->setCompletedStatus();
            $template->setDateTimeGenerated();
            $template->save(false);
        } catch (\Exception $e) {
            $template->setErrorStatus();
            $template->save(false);
            \Yii::error($e);
        }
    }


    /**
     * @param $templateID
     * @return array[]
     * @throws ServerErrorHttpException
     * @throws \DateMalformedPeriodStringException
     * @throws \DateMalformedStringException
     */
    public function getColumns($templateID): array
    {
        $template = self::getReportsTemplate($templateID);
        list($dateTimeStartPeriod, $dateTimeEndPeriod) = $this->getAccountPeriod();
        $dates = [];
        $periods = $this->getSortedPeriods($template->content['periods']);
        if (empty($periods)) {
            $dates = $this->getDatesInRange(new DateTime($dateTimeStartPeriod), new DateTime($dateTimeEndPeriod), true);
        }
        $columns = [['label' => '', 'value' => 'name']];
        $this->startTotal = null;
        $this->endTotal = null;
        $this->excludeDates = [];
        foreach ($dates as $date) {
            $this->setStartTotal($date);
            $this->setEndTotal($date);
            $columns[] = [
                'label' => date('d.m.Y', strtotime($date)),
                'value' => $date
            ];
        }
        foreach ($periods as $period) {
            $datesPeriod = $this->getDatesInRange(new DateTime($period['start']), new DateTime($period['end']));
            foreach ($datesPeriod as $date) {
                if ($this->isExcludeDate($date)) {
                    continue;
                }
                $this->setExcludeDate($date);
                $this->setStartTotal($date);
                $this->setEndTotal($date);
                $columns[] = [
                    'label' => date('d.m.Y', strtotime($date)),
                    'value' => $date
                ];
            }
            $columns[] = [
                'label' => !empty($period['name']) ? $period['name'] : $period['start'] . ' - ' . $period['end'],
                'value' => $period['start'] . ':' . $period['end']
            ];
        }
        if (strtotime($this->startTotal) < strtotime($this->endTotal)) {
            if (empty($periods) || count($periods)  > 1) {
                $columns[] = [
                    'label' => 'ИТОГО',
                    'value' => $this->startTotal . ':' . $this->endTotal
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

        $dates = [];
        $periods = $this->getSortedPeriods($template->content['periods']);
        if (empty($periods)) {
            $dates = $this->getDatesInRange(new DateTime($dateTimeStartPeriod), new DateTime($dateTimeEndPeriod), true);
        }

        $content = [];
        foreach ($template->content as $attribute => $value) {
            if ($attribute === 'periods') {
                continue;
            }
            $this->startTotal = null;
            $this->endTotal = null;
            $this->excludeDates = [];
            $dataAttr = [];
            foreach ($dates as $date) {
                $this->setStartTotal($date);
                $this->setEndTotal($date);
                $dataAttr[$date] = $this->getContentAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
            }

            foreach ($periods as $period) {
                $periodDates = $this->getDatesInRange(new DateTime($period['start']), new DateTime($period['end']));
                foreach ($periodDates as $date) {
                    if ($this->isExcludeDate($date)) {
                        continue;
                    }
                    $this->setExcludeDate($date);
                    $this->setStartTotal($date);
                    $this->setEndTotal($date);
                    $dataAttr[$date] = $this->getContentAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
                }
                $periodAttr = $this->getContentAttribute($attribute, $value, $period['start'] . ' 00:00:00', $period['end'] . ' 23:59:59');
                $periodKey = $period['start'] . ':' . $period['end'];
                $dataAttr[$periodKey] = $periodAttr;
            }
            if (strtotime($this->startTotal) < strtotime($this->endTotal)) {
                if (empty($periods) || count($periods)  > 1) {
                    $totalVale = $this->getContentAttribute($attribute, $value, $this->startTotal . ' 00:00:00', $this->endTotal . ' 23:59:59');
                    $totalKey = $this->startTotal . ':' . $this->endTotal;
                    $dataAttr[$totalKey] = $totalVale;
                }
            }
            if (!empty($dataAttr)) {
                $content[$attribute] = $dataAttr;
            }
        }

        return $content;
    }

    /**
     * @param $templateID
     * @return array
     * @throws ServerErrorHttpException
     * @throws \DateMalformedPeriodStringException
     * @throws \DateMalformedStringException
     */
    public function getArrayRows($templateID): array
    {
        $template = self::getReportsTemplate($templateID);
        $data = $this->getArrayContent($template);
        $columns = $this->getColumns($templateID);
        $groupsByAttribute = [];
        $rows = [];
        $property = [];
        $groupsSubAttribute = [];
        foreach ($data as $attribute => $item) {
            if (isset(self::$ATTRIBUTE_BY_GROUPS[$attribute])) {
                $groupsByAttribute[self::$ATTRIBUTE_BY_GROUPS[$attribute]][] = $attribute;
            }
            foreach ($item as $date => $value) {
                if (is_array($value)) {
                    foreach ($value as $subAttribute => $subValue) {
                        $subKey = $attribute . $subAttribute;
                        if (!isset($groupsSubAttribute[$attribute]) || !in_array($subKey, $groupsSubAttribute[$attribute])) {
                            $groupsSubAttribute[$attribute][] = $subKey;
                        }
                        if (!isset($property[$subKey])) {
                            $property[$subKey]['name'] = $this->getLabelSubAttribute($attribute, $subAttribute);
                        }
                        $property[$subKey][$date] = $subValue;
                    }
                } else {
                    if (!isset($groupsSubAttribute[$attribute])) {
                        $groupsSubAttribute[$attribute] = $attribute;
                    }
                    if (!isset($property[$attribute])) {
                        $property[$attribute]['name'] = self::$ATTRIBUTES_NAME[$attribute];
                    }
                    $property[$attribute][$date] = $value;
                }
            }
        }

        foreach ($groupsByAttribute as $group => $attributes) {
            $rows[] = $this->getEmptyRowGroup(self::$NAME_GROUPS[$group], $columns);
            foreach ($attributes as $attribute) {
                if (isset($groupsSubAttribute[$attribute])) {
                    $valueSubAttribute = $groupsSubAttribute[$attribute];
                    unset($groupsSubAttribute[$attribute]);
                    if (is_array($valueSubAttribute)) {
                        $rows[] = $this->getEmptyRowGroup(self::$ATTRIBUTES_NAME[$attribute], $columns);
                        foreach ($valueSubAttribute as $subAttribute) {
                            $rows[] = $property[$subAttribute];
                        }
                    } else {
                        $rows[] = $property[$attribute];
                    }
                } else {
                    $rows[] = $property[$attribute];
                }
            }
        }

        foreach ($groupsSubAttribute as $key => $value) {
            if (is_array($value)) {
                $rows[] = $this->getEmptyRowGroup(self::$ATTRIBUTES_NAME[$key], $columns);
                foreach ($value as $subAttribute) {
                    $rows[] = $property[$subAttribute];
                }
            } else {
                $rows[] = $property[$key];
            }
        }

        return $rows;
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

    /**
     * @param $attribute
     * @param $subAttribute
     * @return string|null
     */
    private function getLabelSubAttribute($attribute, $subAttribute): string|null
    {
        return match ($attribute) {
            'participants_by_region' => $this->getLabelReceiptParticipantsByRegion($subAttribute),
            'receipt_by_region' => $this->getLabelReceiptParticipantsByRegion($subAttribute),
            'prizes_given_award' => $this->getLabelPrizesGivenAward($subAttribute),
            'split_by_products' => $this->getLabelSplitByProducts($subAttribute),
            'split_geo_top_10' => $subAttribute,
            'number_products_in_receipts' => $subAttribute . 'шт.',
            'number_participants_registered_receipt' => 'Кол-во участников зарегистрировавших ' . $subAttribute . ' чек',
            'reason_rejecting_check' => $subAttribute,
            default => throw new InvalidArgumentException("Unknown attribute: $attribute"),
        };
    }

    /**
     * @param $attribute
     * @param $value
     * @param $startDateTime
     * @param $endDateTime
     * @return array|int|null
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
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
    public static function getReportsTemplate($templateID): ReportsTemplate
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
        }

        return $this->createReportContent($attribute, $startDateTime, $endDateTime, $subAttribute);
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

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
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

    /**
     * @param $startDateTime
     * @param $endDateTime
     * @return array
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\db\Exception
     */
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
            $query = Profile::find()
                ->joinWith('receipts receipt')
                ->where('receipt.id IS NOT NULL')
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['receipt.status' => Receipt::STATUS_APPROVED])
                ->groupBy('profile.id');
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile.id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Profile::find()
                ->where(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->groupBy('profile.id');
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile.id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Profile::find()
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['reg_bot' => 'no'])
                ->groupBy('profile.id');
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile.id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Profile::find()
                ->andWhere(['between', 'profile.created_at', $startDateTime, $endDateTime])
                ->andWhere(['reg_bot' => 'yes'])
                ->groupBy('profile.id');
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile.id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Receipt::find()
                ->where(['between', 'created_at', $startDateTime, $endDateTime]);
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Receipt::find()
                ->where(['in', 'status', [Receipt::STATUS_APPROVED]])
                ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Receipt::find()
                ->where(['in', 'status', [Receipt::STATUS_REJECTED]])
                ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $this->saveValue($model, $query->count());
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
            $query = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->groupBy('profile_id');
            if ($this->isNeedAddLimitCreateProfile()) {
                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $allProfiles = $query->column();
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
            $queryAll = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->groupBy(['profile_id']);
            $queryAnswer = Game::find()
                ->select(['profile_id'])
                ->where(['between', 'created_at', $startDateTime, $endDateTime])
                ->andWhere(['is_correct_answer' => 0])
                ->groupBy(['profile_id']);
            if ($this->isNeedAddLimitCreateProfile()) {
                $queryAll->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                $queryAnswer->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
            }
            $allProfiles = $queryAll->column();
            $incorrectAnswerProfiles = $queryAnswer->column();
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
                foreach (self::SUB_TYPES as $type => $name) {
                    $subAttribute = $type . '_' . $item;
                    $model = $this->getReportContent('split_by_products', $startDateTime, $endDateTime, $subAttribute);
                    if ($model) {
                        if ($type === 'receipts') {
                            $query = Receipt::find()
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $item]);
                            if ($this->isNeedAddLimitCreateProfile()) {
                                $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                            }
                            $value = $query->count();
                        } elseif ($type === 'products') {
                            $query = ReceiptProduct::find()
                                ->alias('product')
                                ->leftJoin('receipt_pattern pattern', 'pattern.id = product.pattern_id')
                                ->leftJoin('receipt receipt', 'receipt.id = product.receipt_id')
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere(['pattern.group' => $item]);
                            if ($this->isNeedAddLimitCreateProfile()) {
                                $query->andWhere(['not in', 'receipt.profile_id', $this->getLimitCreatedProfileByDate()]);
                            }
                            $value = $query->sum('product.quantity');
                        } elseif ($type === 'participants') {
                            $query = Receipt::find()
                                ->select(['receipt.profile_id'])
                                ->andWhere(['between', 'receipt.created_at', $startDateTime, $endDateTime])
                                ->andWhere('(SELECT COUNT(*) FROM receipt_product p LEFT JOIN receipt_pattern pr ON pr.id = p.pattern_id WHERE p.receipt_id = receipt.id AND pr.group=:id) > 0', [':id' => $item])
                                ->groupBy('receipt.profile_id');
                            if ($this->isNeedAddLimitCreateProfile()) {
                                $query->andWhere(['not in', 'receipt.profile_id', $this->getLimitCreatedProfileByDate()]);
                            }
                            $value = $query->count();
                        } else {
                            throw new ServerErrorHttpException('Unknown type - ' . $type);
                        }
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
        $part = str_replace(array_keys(self::SUB_TYPES), '', (string)$subAttribute);
        $type = str_replace($part, '', $subAttribute);
        $key = str_replace('_', '', $part);

        $name = isset(self::SUB_TYPES[$type]) ? '-' . self::SUB_TYPES[$type] : '';
        return (ReceiptPattern::GROUP_MAP[$key] ?? 'Не определенная группа') . $name;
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
                foreach (self::SUB_TYPES as $type => $name) {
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
                $queryCity = Receipt::find()
                    ->where(['status' => Receipt::STATUS_APPROVED])
                    ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                    ->andWhere(['city' => $city]);
                $queryTotal = Receipt::find()
                    ->where(['status' => Receipt::STATUS_APPROVED])
                    ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
                if ($this->isNeedAddLimitCreateProfile()) {
                    $queryCity->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                    $queryTotal->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                }
                $countForCity = $queryCity->count();
                if ($modelAmount) {
                    $this->saveValue($modelAmount, $countForCity);
                }
                if ($modelPercent) {
                    $totalCount = $queryTotal->count();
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
                    $query = Receipt::find()
                        ->alias('r')
                        ->andWhere(['between', 'r.created_at', $startDateTime, $endDateTime])
                        ->andWhere(['r.status' => Receipt::STATUS_APPROVED])
                        ->andWhere('(SELECT SUM(product.quantity) FROM receipt_product product WHERE product.receipt_id = r.id AND product.pattern_id IS NOT NULL GROUP BY product.receipt_id) = ' . $number);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'r.profile_id', $this->getLimitCreatedProfileByDate()]);
                    }
                    $this->saveValue($model, $query->count());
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
                    $query = Receipt::find()
                        ->select('profile_id')
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->groupBy('profile_id')->having('count(*)  ' . $operator . $number);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                    }
                    $this->saveValue($model, $query->count());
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
                    $query = Receipt::find()
                        ->where(['reject_reason' => $item, 'status' => Receipt::STATUS_REJECTED])
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime]);
                    if ($this->isNeedAddLimitCreateProfile()) {
                        $query->andWhere(['not in', 'profile_id', $this->getLimitCreatedProfileByDate()]);
                    }
                    $this->saveValue($model, $query->count());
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

    /**
     * @param DateTime $startDate
     * @param DateTime $endDate
     * @return array
     * @throws \DateMalformedPeriodStringException
     */
    private function getDatesInRange(DateTime $startDate, DateTime $endDate, bool $limitToday = false): array
    {
        $dates = [];
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($startDate, $interval, $endDate, DatePeriod::INCLUDE_END_DATE);
        foreach ($period as $date) {
            $dateFormat = $date->format('Y-m-d');
            if ($limitToday && !$this->isDateComeOrPassed($dateFormat)) {
                continue;
            }
            $dates[] = $dateFormat;
        }
        return $dates;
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
     * @param string $date
     * @return bool
     * @throws \DateMalformedStringException
     */
    private function isDateComeOrPassed(string $date): bool
    {
        $now = new DateTime();
        $dateTime = date('Y-m-d 00:00:00', strtotime($date));
        return $now >= new DateTime($dateTime);
    }

    /**
     * @param string|null $alias
     * @return \yii\db\ActiveQuery
     */
    private function getLimitCreatedProfileByDate(string $alias = null): \yii\db\ActiveQuery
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
     * @return bool
     */
    private function isNeedAddLimitCreateProfile(): bool
    {
        return !empty(PrizeDistribution::LIMIT_DATE_CREATE_PROFILE);
    }

    /**
     * @param array $periods
     * @return array
     */
    private function getSortedPeriods(array $periods): array
    {
        usort($periods, function ($a, $b) {
            return strtotime($a['end']) <=> strtotime($b['end']);
        });

        return $periods;
    }

    /**
     * @param string $date
     * @return void
     */
    private function setStartTotal(string $date): void
    {
        if ($this->startTotal === null) {
            $this->startTotal = $date;
        } else {
            if (strtotime($date) < strtotime($this->startTotal)) {
                $this->startTotal = $date;
            }
        }
    }

    /**
     * @param string $date
     * @return void
     */
    private function setEndTotal(string $date): void
    {
        if ($this->endTotal === null) {
            $this->endTotal = $date;
        } else {
            if (strtotime($date) > strtotime($this->endTotal)) {
                $this->endTotal = $date;
            }
        }
    }

    /**
     * @param string $date
     * @return void
     */
    private function setExcludeDate(string $date): void
    {
        if (!in_array($date, $this->excludeDates)) {
            $this->excludeDates[] = $date;
        }
    }

    /**
     * @param string $date
     * @return bool
     */
    private function isExcludeDate(string $date): bool
    {
        return in_array($date, $this->excludeDates);
    }

}