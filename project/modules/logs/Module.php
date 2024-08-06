<?php

namespace app\modules\logs;

use app\modules\logs\models\Log;

/**
 * logs module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\logs\controllers';

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            Log::class,
        ];
    }
}
