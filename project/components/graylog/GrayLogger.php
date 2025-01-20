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

    /**
     * @var array
     */
    public static array $MAP_YII_LEVEL_NAME = [
        Logger::LEVEL_TRACE => LogLevel::DEBUG,
        Logger::LEVEL_PROFILE => LogLevel::DEBUG,
        Logger::LEVEL_PROFILE_BEGIN => LogLevel::DEBUG,
        Logger::LEVEL_PROFILE_END => LogLevel::DEBUG,
        Logger::LEVEL_INFO => LogLevel::INFO,
        Logger::LEVEL_WARNING => LogLevel::WARNING,
        Logger::LEVEL_ERROR => LogLevel::ERROR
    ];

    /**
     * @param int $yiiLevel
     * @param string $default
     * @return mixed
     * @throws \Exception
     */
    public static function getNameByYiiLevelInt(int $yiiLevel, string $default = LogLevel::INFO): string
    {
        return ArrayHelper::getValue(self::$MAP_YII_LEVEL_NAME, $yiiLevel, $default);
    }

    /**
     * @param string $nameLevel
     * @param int $default
     * @return int
     */
    public static function getYiiLevelIntByName(string $nameLevel, int $default = Logger::LEVEL_INFO): int
    {
        if (($key = array_search($nameLevel, self::$MAP_YII_LEVEL_NAME)) !== false) {
            return $key;
        }
        return $default;
    }

    /**
     * @param string $name
     * @param array $arguments
     * @return void
     */
    public static function __callStatic(string $name, array $arguments)
    {
        static::writeLog($name, $arguments);
    }

    /**
     * @param ActionEvent $event
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    /**
     * @param ActionEvent $event
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public static function apiActionEvent(ActionEvent $event): void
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

    /**
     * @param string $name
     * @param array $message
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public static function writeLog(string $name, array $message): void
    {
        $isConsole = Yii::$app instanceof \yii\console\Application;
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
            $url = $isConsole ? "Run in console command or queue" : Yii::$app->request->url;
            $module = Yii::$app->controller->module ? Yii::$app->controller->module->id : 'Нет модуля';
            $controller = Yii::$app->controller->id;
            $action = Yii::$app->controller->action->id;
            $route = Yii::$app->requestedRoute;
            $message['additional']['module'] = $module;
            $message['additional']['controller'] = $controller;
            $message['additional']['action'] = $action;
            $message['additional']['route'] = $route;
            $message['additional']['url'] = $url;
        }
        if ($name === 'api' && !$isConsole) {
            $getData = $_GET;
            $postData = empty($_POST) ? Yii::$app->request->getBodyParams() : $_POST;
            $requestData = Yii::$app->request->getHeaders()->toArray();
            $message['additional']['GET'] = $getData;
            $message['additional']['POST'] = $postData;
            $message['additional']['request'] = $requestData;
        }

        $level = self::getYiiLevelIntByName($name);

        \Yii::getLogger()->log($message, $level, $category);
    }
}
