<?php
namespace app\components\graylog;

use Psr\Log\LogLevel;
use Yii;
use yii\base\ActionEvent;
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

    public static function apiActionEvent(ActionEvent $event)
    {
        $result = $event->result;
        if (is_object($result)) {
            $result = Yii::createObject('yii\rest\Serializer')->serialize($result);
        }
        self::api(
            'API action - ' . Yii::$app->request->url,
            '',
            ['response' => $result],
            $event->action->controller::class . '::' . $event->action->id
        );
    }

    public static function writeLog(string $name, array $message)
    {
        $argOffset = 0;

        $message['short'] = ArrayHelper::remove($message, (string)(0 + $argOffset));
        $message['full'] = ArrayHelper::remove($message, (string)(1 + $argOffset));
        $message['additional'] = ArrayHelper::remove($message, (string)(2 + $argOffset));

        $category = ArrayHelper::remove($message, (string)(3 + $argOffset), 'graylog');
        if ($name === 'api' || $name === 'action') {
            if ($category !== 'graylog') {
                $message['additional']['replace_category'] = $category;
            }
            $category = $name;
        }
        if ($name === 'api') {
            $getData = $_GET;
            $postData = $_POST;
            $requestData = Yii::$app->request->getHeaders()->toArray();
            $requestBodyParams = Yii::$app->request->getBodyParams();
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
            $message['additional']['GET'] = $getData;
            $message['additional']['POST'] = $postData;
            $message['additional']['request'] = $requestData;
            //$message['additional']['requestBodyParams'] = $requestBodyParams;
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
