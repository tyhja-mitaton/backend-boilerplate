<?php

namespace app\modules\params;

use app\modules\params\models\Param;

/**
 * params module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\params\controllers';

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            Param::class,
        ];
    }
}
