<?php

namespace app\modules\bots;

use app\modules\bots\models\Bot;
use yii\base\BootstrapInterface;

/**
 * bots module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\bots\controllers';
    public $consoleControllerNamespace = 'app\modules\bots\commands';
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
            Bot::class,
        ];
    }
}
