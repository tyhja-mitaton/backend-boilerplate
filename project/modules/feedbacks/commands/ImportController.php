<?php

namespace app\modules\feedbacks\commands;

use app\modules\feedbacks\models\Feedback;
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
            $feedback = new Feedback();
            $feedback->type = Feedback::TYPE_GARANT;
            $feedback->code = 'pm'.$i;
            $feedback->save();
        }
        return ExitCode::OK;
    }
}
