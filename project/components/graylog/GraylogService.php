<?php

namespace app\components\graylog;

use Gelf\Message;
use Gelf\Transport\TransportInterface;
use yii\base\BaseObject;
use yii\di\Instance;
use yii\helpers\VarDumper;

class GraylogService extends BaseObject
{
    /** @var GraylogMessage */
    public $message;

    /** @var array */
    public $transport = [];

    /** @var string|null  */
    public $source = null;


    public function __construct(GraylogMessage $message, $params = [])
    {
        $this->message = $message;
        parent::__construct($params);
    }

    public function push()
    {
        $publisher = \Yii::createObject(\Gelf\Publisher::class);
        /** @var TransportInterface $transport */
        $transport = Instance::ensure($this->transport, TransportInterface::class);
        $publisher->addTransport($transport);

        $gelfMessage = $this->createMessage();
        $publisher->publish($gelfMessage);
    }
    private function createMessage(): Message
    {
        $message = new Message();
        if (!empty($this->source)) {
            $message->setHost($this->source);
        }
        $message->setLevel($this->message->level)
            ->setTimestamp($this->message->timestamp)
            ->setShortMessage($this->message->shortMessage)
            ->setAdditional('category', $this->message->category)
            ->setAdditional('level_name', $this->message->level_name);

        if (!empty($this->message->line) && !empty($this->message->file)) {
            $message->setAdditional('file', $this->message->file);
            $message->setAdditional('line', $this->message->line);
        }

        if (!empty($this->message->fullMessage)) {
            $message->setFullMessage($this->message->fullMessage);
        }
        if (!empty($this->message->traces)) {
            $message->setAdditional('trace', implode("\n", $this->message->traces));
        }

        if (is_array($this->message->additionals) && !empty($this->message->additionals)) {
            foreach ($this->message->additionals as $key => $val) {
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