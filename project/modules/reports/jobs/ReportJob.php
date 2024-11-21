<?php

namespace app\modules\reports\jobs;

use app\modules\reports\models\ReportService;
use yii\base\BaseObject;

class ReportJob extends BaseObject implements \yii\queue\JobInterface
{

    /* @var int */
    public $templateID;

    /** @var bool  */
    public $rewrite = false;

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $service = new ReportService(['rewrite' => $this->rewrite]);
        $service->generateReport($this->templateID);
    }

}
