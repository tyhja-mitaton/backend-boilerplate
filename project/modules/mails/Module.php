<?php

namespace app\modules\mails;

use app\modules\mails\models\Mail;

/**
 * mails module definition class
 *
 * @property-read array|string[] $models
 * @property-read string $api
 */
class Module extends \app\components\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\mails\controllers';

}
