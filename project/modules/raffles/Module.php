<?php

namespace app\modules\raffles;

use app\modules\raffles\models\Raffle;
use yii\base\BootstrapInterface;

/**
 * raffles module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\raffles\controllers';
    public $consoleControllerNamespace = 'app\modules\raffles\commands';
    public $console = true;
   
    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            Raffle::class,
        ];
    }
}
