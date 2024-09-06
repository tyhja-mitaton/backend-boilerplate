<?php

namespace app\components;

use yii\console\Application;

/**
 * Class DbTarget An Enhanced DB Target for Yii2 Log Component.
 *
 * @property double $requestedAt
 */
class Module extends \yii\base\Module
{
    public $console = false;
    public $consoleControllerNamespace = '';

    public function bootstrap($app): void
    {
        if ($app instanceof Application) {
            $this->controllerNamespace = $this->consoleControllerNamespace;
        }
    }
}