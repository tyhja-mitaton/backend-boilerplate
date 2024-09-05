<?php

namespace app\modules\feedbacks;

use app\modules\feedbacks\models\Feedback;
use yii\base\BootstrapInterface;

/**
 * feedbacks module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\feedbacks\controllers';
    public $consoleControllerNamespace = 'app\modules\feedbacks\commands';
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
            Feedback::class,
        ];
    }
}
