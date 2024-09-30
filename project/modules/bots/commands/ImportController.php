<?php

namespace app\modules\bots\commands;

use app\modules\bots\models\Bot;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Добавляем призы, что бы лишных призов не было
 * */
class ImportController extends Controller
{
    public function actionGarant(): int
    {
        exit;
        $count = 200000;
        for ($i = 1; $i <= $count; $i++){
            $bot = new Bot();
            $bot->type = Bot::TYPE_GARANT;
            $bot->code = 'pm'.$i;
            $bot->save();
        }
        return ExitCode::OK;
    }
}
