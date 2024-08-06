<?php

namespace app\modules\congratulations;

use app\modules\congratulations\models\Congratulation;
use yii\base\BootstrapInterface;

/**
 * congratulations module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\congratulations\controllers';
    public $consoleControllerNamespace = 'app\modules\congratulations\commands';
    public $console = true;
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
            Congratulation::class,
        ];
    }
}
