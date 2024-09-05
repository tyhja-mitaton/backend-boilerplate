<?php

namespace app\modules\prizes\commands;

use app\modules\prizes\models\Prize;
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
            $prize = new Prize();
            $prize->type = Prize::TYPE_GARANT;
            $prize->code = 'pm'.$i;
            $prize->save();
        }
        return ExitCode::OK;
    }
}
