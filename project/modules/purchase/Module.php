<?php

namespace app\modules\purchase;

use app\modules\purchase\models\Purchase;
use yii\base\BootstrapInterface;

/**
 * Quest module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\purchase\controllers';
   
    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            Purchase::class,
        ];
    }

    public static function getApi(): string
    {
        return file_get_contents(__DIR__.'/jsons/swagger.json');
    }
}
