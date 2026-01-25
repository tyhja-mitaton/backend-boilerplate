<?php

namespace app\modules\receipts;

use app\modules\receipts\models\Receipt;
use yii\base\BootstrapInterface;

/**
 * receipts module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module  implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\receipts\controllers';

    public $consoleControllerNamespace = 'app\modules\receipts\commands';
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
            Receipt::class,
        ];
    }
}
