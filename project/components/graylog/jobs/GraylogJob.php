<?php

namespace app\components\graylog\jobs;

use yii\base\BaseObject;
use Gelf\Message;
use Gelf\Publisher;
use Gelf\Transport\UdpTransport;
use yii\helpers\VarDumper;

class GraylogJob extends BaseObject implements \yii\queue\JobInterface
{
    /** @var string|int|null */
    public $level;

    /** @var string|null */
    public $category;

    /** @var string|null|int */
    public $timestamp;


    /** @var string|null */
    public $shortMessage;

    /** @var string|null */
    public $fullMessage;

    /** @var string|null|int */
    public $line;

    /** @var string|null */
    public $file;

    /** @var array  */
    public $traces = [];

    /** @var array  */
    public $additionals = [];

    /* @var string|null */
    public $host = null;

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $host = \Yii::$app->params['graylog']['host'];
        $port = \Yii::$app->params['graylog']['port'];
        $chunkSize = \Yii::$app->params['graylog']['chunkSize'] ?? UdpTransport::CHUNK_SIZE_LAN;
        $transport = new UdpTransport($host, $port, $chunkSize);

        $publisher = new Publisher($transport);
        $message = $this->createMessage();
        $publisher->publish($message);
    }

    /**
     * @return Message
     */
    private function createMessage(): Message
    {
        $message = new Message();
        if (!empty($this->host)) {
            $message->setHost($this->host);
        }
        $message->setLevel($this->level)
            ->setTimestamp($this->timestamp)
            ->setShortMessage($this->shortMessage)
            ->setAdditional('category', $this->category);
        if (!empty($this->line) && !empty($this->file)) {
            $message->setAdditional('file', $this->file);
            $message->setAdditional('line', $this->line);
        }

        if (!empty($this->fullMessage)) {
            $message->setFullMessage($this->fullMessage);
        }
        if (!empty($this->traces)) {
            $message->setAdditional('trace', implode("\n", $this->traces));
        }

        if (is_array($this->additionals) && !empty($this->additionals)) {
            foreach ($this->additionals as $key => $val) {
                if (is_string($key)) {
                    if (!is_string($val)) {
                        $val = VarDumper::dumpAsString($val);
                    }
                    $message->setAdditional($key, $val);
                }
            }
        }

        return $message;
    }
}
