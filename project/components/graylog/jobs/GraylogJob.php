<?php

namespace app\components\graylog\jobs;

use app\components\graylog\GraylogMessage;
use app\components\graylog\GraylogService;
use yii\base\BaseObject;
use Gelf\Message;
use Gelf\Publisher;
use Gelf\Transport\UdpTransport;
use yii\helpers\VarDumper;

class GraylogJob extends BaseObject implements \yii\queue\JobInterface
{

    /* @var string|null */
    public $source = null;

    /** @var array|null  */
    public $transport = [];

    /** @var array  */
    public $message = [];

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $message = new GraylogMessage($this->message);
        $service = new GraylogService($message, [
            'transport' => $this->transport,
            'source' => $this->source
        ]);

        $service->push();
    }

}
