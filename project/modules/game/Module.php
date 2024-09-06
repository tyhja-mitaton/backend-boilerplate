<?php

namespace app\modules\game;

use app\modules\game\models\Game;
use yii\base\BootstrapInterface;

/**
 * Game module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\game\controllers';
   
    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            Game::class,
        ];
    }

    public static function getApi(): string
    {
        return file_get_contents(__DIR__.'/jsons/swagger.json');
    }
}
