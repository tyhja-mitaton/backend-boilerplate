<?php

$host = getenv('REDIS_DB_HOST');
$dataBase = getenv('REDIS_DB_DATABASE');
$port = getenv('REDIS_DB_PORT');
$user = getenv('REDIS_DB_USER');
$password = getenv('REDIS_DB_PASSWORD');

return [
    'class' => yii\redis\Connection::class,
    'hostname' => $host,
    'port' => $port,
    'database' => $dataBase,
    'username' => empty($user) ? null : $user,
    'password' => empty($password) ? null : $password,
];