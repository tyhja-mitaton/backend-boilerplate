<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;

abstract class Command
{
    protected Telegram $telegram;

    public function __construct(Telegram $telegram)
    {
        $this->telegram = $telegram;
    }
    public abstract function execute(...$params);
}