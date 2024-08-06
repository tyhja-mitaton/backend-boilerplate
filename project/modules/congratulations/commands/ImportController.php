<?php

namespace app\modules\congratulations\commands;

use app\modules\congratulations\models\Congratulation;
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
            $congratulation = new Congratulation();
            $congratulation->type = Congratulation::TYPE_GARANT;
            $congratulation->code = 'pm'.$i;
            $congratulation->save();
        }
        return ExitCode::OK;
    }
}
