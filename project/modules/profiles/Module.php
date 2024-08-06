<?php

namespace app\modules\profiles;

use app\modules\profiles\models\Profile;

/**
 * profiles module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\profiles\controllers';

    /**
     * {}
     */
    public static function getApi(): string
    {
        return file_get_contents(__DIR__.'/jsons/swagger.json');
    }

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            Profile::class,
        ];
    }
}
