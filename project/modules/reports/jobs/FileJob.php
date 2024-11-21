<?php

namespace app\modules\reports\jobs;

use app\modules\reports\models\ReportService;
use app\modules\reports\models\ReportsFile;
use yii\base\BaseObject;
use yii\console\Exception;

class FileJob extends BaseObject implements \yii\queue\JobInterface
{

    /* @var int */
    public $fileId;

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $model = ReportsFile::findOne($this->fileId);
        if ($model === null) {
            throw new Exception('File not found');
        }
        $service = new ReportService();
        $fileName = $service->generateFile($model);
        $model->updateAttributes(['file_name' => $fileName]);
    }

}
