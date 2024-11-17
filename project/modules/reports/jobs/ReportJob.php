<?php

namespace app\modules\reports\jobs;

use app\components\graylog\GraylogMessage;
use app\components\graylog\GraylogService;
use app\modules\reports\models\ReportService;
use yii\base\BaseObject;
use Gelf\Message;
use Gelf\Publisher;
use Gelf\Transport\UdpTransport;
use yii\helpers\VarDumper;

class ReportJob extends BaseObject implements \yii\queue\JobInterface
{

    /* @var int */
    public $templateID;

    public $startPeriod;

    public $endPeriod;

    /** @var bool  */
    public $rewrite = false;



    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $service = new ReportService(['rewrite' => $this->rewrite]);
        $service->generateReport($this->templateID, $this->startPeriod, $this->endPeriod);
    }

}
