<?php

namespace app\modules\files;

use app\modules\files\models\File;

/**
 * files module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\files\controllers';

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            File::class,
        ];
    }
}
