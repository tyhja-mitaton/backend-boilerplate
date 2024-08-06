<?php

namespace app\modules\users;

use app\modules\users\models\User;

/**
 * users module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\users\controllers';

    /**
     * @return string[]
     */
    public static function getModels(): array
    {
        return [
            User::class,
        ];
    }
}
