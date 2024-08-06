<?php
// comment out the following two lines when deployed to production
defined('YII_DEBUG') or define('YII_DEBUG', false);
// defined('YII_ENV') or define('YII_ENV', 'dev');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
date_default_timezone_set('Europe/Moscow');
ini_set('date.timezone', 'Europe/Moscow');
//$dotenv = \Dotenv\Dotenv::createUnsafeImmutable(__DIR__ . '/../');
//$dotenv->load();

$config = require __DIR__ . '/../config/web.php';

function vd($var, $exit = true){
    \yii\helpers\VarDumper::dump($var, 10, true);
    if($exit){exit;}
}

(new yii\web\Application($config))->run();
