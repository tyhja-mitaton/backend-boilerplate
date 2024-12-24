<?php

namespace app\modules\reports\models;

use app\modules\params\models\Param;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\reports\jobs\FileJob;
use app\modules\reports\jobs\ReportJob;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
use DateInterval;
use DatePeriod;
use DateTime;
use InvalidArgumentException;
use Yii;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\helpers\VarDumper;
use yii\web\ServerErrorHttpException;

class ReportService extends Model
{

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

    private string|null $startTotal = null;
    private string|null $endTotal = null;
    private array $excludeDates = [];

    private array $models = [];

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
                if (($model = $this->getModelAttribute($attribute)) === null) {
                    continue;
                }

                $this->startTotal = null;
                $this->endTotal = null;
                $this->excludeDates = [];
                foreach ($dates as $date) {
                    $this->setStartTotal($date);
                    $this->setEndTotal($date);
                    $model->updateValueAttribute($date . ' 00:00:00', $date . ' 23:59:59', $value);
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
                            $model->updateValueAttribute($date . ' 00:00:00', $date . ' 23:59:59', $value);
                        }
                        $model->updateValueAttribute($period['start'] . ' 00:00:00', $period['end'] . ' 23:59:59', $value);
                    }
                }
                if (strtotime($this->startTotal) < strtotime($this->endTotal)) {
                    if (empty($periods) || count($periods)  > 1) {
                        $model->updateValueAttribute($this->startTotal . ' 00:00:00', $this->endTotal . ' 23:59:59', $value);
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
     * @throws InvalidConfigException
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
            if (($model = $this->getModelAttribute($attribute)) === null) {
                continue;
            }
            $this->startTotal = null;
            $this->endTotal = null;
            $this->excludeDates = [];
            $dataAttr = [];
            foreach ($dates as $date) {
                $this->setStartTotal($date);
                $this->setEndTotal($date);
                $dataAttr[$date] = $model->getValueAttribute($date . ' 00:00:00', $date . ' 23:59:59', $value);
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
                    $dataAttr[$date] = $model->getValueAttribute($date . ' 00:00:00', $date . ' 23:59:59', $value);
                }
                $periodAttr = $model->getValueAttribute($period['start'] . ' 00:00:00', $period['end'] . ' 23:59:59', $value);
                $periodKey = $period['start'] . ':' . $period['end'];
                $dataAttr[$periodKey] = $periodAttr;
            }
            if (strtotime($this->startTotal) < strtotime($this->endTotal)) {
                if (empty($periods) || count($periods)  > 1) {
                    $totalVale = $model->getValueAttribute($this->startTotal . ' 00:00:00', $this->endTotal . ' 23:59:59', $value);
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
     * @throws InvalidConfigException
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
            if (($model = $this->getModelAttribute($attribute)) === null) {
                continue;
            }
            if ($model->getTypeReport() !== null) {
                $groupsByAttribute[$model->getTypeReport()][] = $attribute;
            }
            foreach ($item as $date => $value) {
                if (is_array($value)) {
                    foreach ($value as $subAttribute => $subValue) {
                        $subKey = $attribute . $subAttribute;
                        if (!isset($groupsSubAttribute[$attribute]) || !in_array($subKey, $groupsSubAttribute[$attribute])) {
                            $groupsSubAttribute[$attribute][] = $subKey;
                        }
                        if (!isset($property[$subKey])) {
                            $property[$subKey]['name'] = $model->getLabelSubAttribute($subAttribute);
                        }
                        $property[$subKey][$date] = $subValue;
                    }
                } else {
                    if (!isset($groupsSubAttribute[$attribute])) {
                        $groupsSubAttribute[$attribute] = $attribute;
                    }
                    if (!isset($property[$attribute])) {
                        $property[$attribute]['name'] = $model::getLabelAttribute();
                    }
                    $property[$attribute][$date] = $value;
                }
            }
        }

        foreach ($groupsByAttribute as $group => $attributes) {
            $rows[] = $this->getEmptyRowGroup(AbstractSubParagraph::$nameReportGroups[$group], $columns);
            foreach ($attributes as $attribute) {
                $model = $this->getModelAttribute($attribute);
                if (isset($groupsSubAttribute[$attribute])) {
                    $valueSubAttribute = $groupsSubAttribute[$attribute];
                    unset($groupsSubAttribute[$attribute]);
                    if (is_array($valueSubAttribute)) {
                        $rows[] = $this->getEmptyRowGroup($model::getLabelAttribute(), $columns);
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
                $model = $this->getModelAttribute($key);
                $rows[] = $this->getEmptyRowGroup($model::getLabelAttribute(), $columns);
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
     * @param string $attribute
     * @return AbstractSubParagraph|null
     * @throws \yii\base\InvalidConfigException
     */
    private function getModelAttribute(string $attribute): mixed
    {
        if (isset($this->models[$attribute])) {
            return $this->models[$attribute];
        }

        $model = ReportsTemplate::getInstanceByAttribute($attribute, $this->rewrite);
        if ($model === null) {
            return null;
        }
        $this->models[$attribute] = $model;
        return $model;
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
    private function isDateComeOrPassed(string $date): bool
    {
        $now = new DateTime();
        $dateTime = date('Y-m-d 00:00:00', strtotime($date));
        return $now >= new DateTime($dateTime);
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