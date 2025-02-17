<?php

namespace app\modules\poll;

use app\modules\poll\models\PollReport;

class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\poll\controllers';

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            PollReport::class,
        ];
    }
}