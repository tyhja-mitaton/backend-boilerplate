<?php

namespace app\modules\reports;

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

    /** @var string  */
    public $consoleControllerNamespace = 'app\modules\reports\commands';

    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\reports\controllers';

    /**
     * @var string
     */
    public $queue = 'queue';
   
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
