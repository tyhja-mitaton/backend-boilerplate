<?php

namespace app\modules\reports\models;

use app\components\interfaces\ReceiptRegionInterface;
use app\modules\params\models\Param;
use app\modules\profiles\models\Profile;
use app\modules\reports\jobs\ReportJob;
use DateInterval;
use DatePeriod;
use DateTime;
use InvalidArgumentException;
use yii\base\Model;
use yii\helpers\Json;
use yii\web\ServerErrorHttpException;

class ReportService extends Model
{
    /**
     * @var string
     */
    public $queue = 'queue';

    /**
     * @param $templateReportId
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\base\InvalidConfigException
     */
    public function pushJob($templateReportId)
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

        \Yii::$app->get($this->queue)->push(new ReportJob([
            'templateID' => $templateReportId,
            'startPeriod' => $dateTimeStartPeriod->format('Y-m-d H:i:s'),
            'endPeriod' => $endPeriod
        ]));
    }

    public function generateReport($templateID, $startPeriod, $endPeriod)
    {
        $template = ReportsTemplate::findOne($templateID);
        if ($template === null) {
            throw new ServerErrorHttpException('Template not found');
        }
        $dates = $this->getDatesInRange(new DateTime($startPeriod), new DateTime($endPeriod));
        foreach ($template->content as $attribute => $value) {
            foreach ($dates as $date) {
                $this->processAttribute($attribute, $value, $date . ' 00:00:00', $date . ' 23:59:59');
            }
        }
    }

    private function processAttribute($attribute, $value, $startDateTime, $endDateTime)
    {
        match ($attribute) {
            'participants_by_region' => $this->participantsByRegion($value, $startDateTime, $endDateTime),
            'receipt_by_region' => $this->receiptByRegion($value, $startDateTime, $endDateTime),
            'total_unique_participants_1_receipt' => $this->totalUniqueParticipants1Receipt($value, $startDateTime, $endDateTime),
            'total_unique_participants' => $this->totalUniqueParticipants($value, $startDateTime, $endDateTime),
            'registered_via_website' => $this->registeredViaWebsite($value, $startDateTime, $endDateTime),
            'registered_via_bot' => $this->registeredViaBot($value, $startDateTime, $endDateTime),
            'total_receipts' => $this->totalReceipts($value, $startDateTime, $endDateTime),
            'total_receipts_approved' => $this->totalReceiptsApproved($value, $startDateTime, $endDateTime),
            'total_receipts_rejected' => $this->totalReceiptsRejected($value, $startDateTime, $endDateTime),
            'total_played_game' => $this->totalPlayedGame($value, $startDateTime, $endDateTime),
            'total_answered_correctly' => $this->totalAnsweredCorrectly($value, $startDateTime, $endDateTime),
            'prizes_given_award' => $this->prizesGivenAward($value, $startDateTime, $endDateTime),
            'split_by_products' => $this->splitByProducts($value, $startDateTime, $endDateTime),
            'split_geo_top_10' => $this->splitGeoTop10($value, $startDateTime, $endDateTime),
            'number_products_in_receipts' => $this->numberProductsInReceipts($value, $startDateTime, $endDateTime),
            'number_participants_registered_receipt' => $this->numberParticipantsRegisteredReceipt($value, $startDateTime, $endDateTime),
            'reason_rejecting_check' => $this->reasonRejectingCheck($value, $startDateTime, $endDateTime),
            default => throw new InvalidArgumentException("Unknown attribute: $attribute"),
        };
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
     * @param $attribute
     * @param $date
     * @param $subAttribute
     * @return array|\yii\db\ActiveRecord|null
     */
    private function getReportContent(string $attribute, string $date, string $subAttribute = null): array|ReportContent|null
    {
        return ReportContent::find()
            ->andWhere(['attribute' => $attribute, 'date' => date('Y-m-d', strtotime($date))])
            ->andFilterWhere(['sub_attribute' => $subAttribute])->limit(1)->one();
    }

    /**
     * @param string $attribute
     * @param string $date
     * @param string|null $subAttribute
     * @return ReportContent
     * @throws \DateMalformedStringException
     */
    private function createReportContent(string $attribute, string $date, string $subAttribute = null): ReportContent
    {
        return new ReportContent([
            'attribute' => $attribute,
            'date' => date('Y-m-d', strtotime($date)),
            'subAttribute' => $subAttribute,
            'finish' => $this->datePassed($date)
        ]);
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

// Заглушки функций
    private function participantsByRegion($value, $startDateTime, $endDateTime)
    {
        if ($this->checkBooleanValue($value)) {
            foreach (ReceiptRegionInterface::REGION_NAMES as $name => $ids) {
                $content = $this->getReportContent('participants_by_region', $startDateTime, $name);
                if (empty($content) || !$content->finish) {
                    if (empty($content)) {
                        $content = $this->createReportContent('participants_by_region', $startDateTime, $name);
                    }
                    $value = Profile::find()
                        ->andWhere(['between', 'created_at', $startDateTime, $endDateTime])
                        ->andWhere(['in', 'receipt_region', $ids])->count();
                    $content->value = $value;
                    $content->finish = !$content->finish ? $this->datePassed($startDateTime) : $content->finish;
                    if (!$content->save()) {
                        throw new ServerErrorHttpException('Error saving ReportContent Error: ' . Json::encode($content->errors));
                    }
                }
            }

        }
    }

    private function receiptByRegion($value, $startDateTime, $endDateTime) {}

    private function totalUniqueParticipants1Receipt($value, $startDateTime, $endDateTime) {}

    private function totalUniqueParticipants($value, $startDateTime, $endDateTime) {}

    private function registeredViaWebsite($value, $startDateTime, $endDateTime) {}

    private function registeredViaBot($value, $startDateTime, $endDateTime) {}

    private function totalReceipts($value, $startDateTime, $endDateTime) {}

    private function totalReceiptsApproved($value, $startDateTime, $endDateTime) {}

    private function totalReceiptsRejected($value, $startDateTime, $endDateTime) {}

    private function totalPlayedGame($value, $startDateTime, $endDateTime) {}

    private function totalAnsweredCorrectly($value, $startDateTime, $endDateTime) {}

    private function prizesGivenAward($value, $startDateTime, $endDateTime) {}

    private function splitByProducts($value, $startDateTime, $endDateTime) {}

    private function splitGeoTop10($value, $startDateTime, $endDateTime) {}

    private function numberProductsInReceipts($value, $startDateTime, $endDateTime) {}

    private function numberParticipantsRegisteredReceipt($value, $startDateTime, $endDateTime) {}

    private function reasonRejectingCheck($value, $startDateTime, $endDateTime) {}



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