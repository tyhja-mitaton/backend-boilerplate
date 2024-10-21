<?php
namespace app\components\graylog;

use Psr\Log\LogLevel;
use Yii;
use yii\base\Component;
use yii\helpers\ArrayHelper;
use yii\log\Logger;

/**
 * Class Log
 * @method static void debug(array|string $short, array|string $full = '', array $additional = [], $category = 'graylog')
 * @method static void info(array|string $short, array|string $full = '', array $additional = [], $category = 'graylog')
 * @method static void warning(array|string $short, array|string $full = '', array $additional = [], $category = 'graylog')
 * @method static void error(array|string $short, array|string $full = '', array $additional = [], $category = 'graylog')
 * @method static void api(array|string $short, array|string $full = '', array $additional = [], $category = 'api')
 * @method static void action(array|string $short, array|string $full = '', array $additional = [], $category = 'action')
 *
 */
class GrayLogger extends Component
{
    public static function __callStatic(string $name, array $arguments)
    {
        static::writeLog($name, $arguments);
    }

    public static function writeLog(string $name, array $message)
    {
        $argOffset = 0;

        $message['short'] = ArrayHelper::remove($message, (string)(0 + $argOffset));
        $message['full'] = ArrayHelper::remove($message, (string)(1 + $argOffset));
        $message['additional'] = ArrayHelper::remove($message, (string)(2 + $argOffset));

        $category = ArrayHelper::remove($message, (string)(3 + $argOffset), 'graylog-' . $name);
        if ($name === 'api' || $name === 'action') {
            $category = $name;
        }
        if ($name === 'api') {
            $getData = Yii::$app->request->get();
            $postData = Yii::$app->request->post();
            $requestData = Yii::$app->request->getHeaders()->toArray();
            $module = Yii::$app->controller->module ? Yii::$app->controller->module->id : 'Нет модуля';
            $controller = Yii::$app->controller->id;
            $action = Yii::$app->controller->action->id;
            $route = Yii::$app->requestedRoute;
            $url = Yii::$app->request->url;
            $message['additional']['module'] = $module;
            $message['additional']['controller'] = $controller;
            $message['additional']['action'] = $action;
            $message['additional']['route'] = $route;
            $message['additional']['url'] = $url;
            $message['additional']['GET'] = json_encode($getData);
            $message['additional']['POST'] = json_encode($postData);
            $message['additional']['request'] = json_encode($requestData);
        }

        $level = self::mapYiiLevel($name);

        \Yii::getLogger()->log($message, $level, $category);
    }


    public static function mapYiiLevel($logLevel)
    {
        return ArrayHelper::getValue([
            LogLevel::DEBUG => Logger::LEVEL_TRACE,
            LogLevel::INFO => Logger::LEVEL_INFO,
            LogLevel::WARNING => Logger::LEVEL_WARNING,
            LogLevel::ERROR => Logger::LEVEL_ERROR,
        ], $logLevel, Logger::LEVEL_INFO);
    }
}
