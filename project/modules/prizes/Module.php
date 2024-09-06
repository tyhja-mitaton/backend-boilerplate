<?php

namespace app\modules\prizes;

use app\modules\prizes\models\Prize;
use yii\base\BootstrapInterface;

/**
 * prizes module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\prizes\controllers';
    public $consoleControllerNamespace = 'app\modules\prizes\commands';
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
            Prize::class,
        ];
    }
}
