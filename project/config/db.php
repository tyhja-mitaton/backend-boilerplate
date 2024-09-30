<?php

use yii\db\Connection;

$host = getenv('MARIADB_HOST');
$db = getenv('MARIADB_DATABASE');
$user = getenv('MARIADB_USER');
$password = getenv('MARIADB_PASSWORD');
$ssl = getenv('MARIADB_SSL');
$attributes = [];
if ($ssl === 'yes'){
    $attributes = [
        \PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        \PDO::MYSQL_ATTR_SSL_CA => dirname(__DIR__) . '/ssl/CA.pem',
    ];
}
return [
    'class' => Connection::class,
    'dsn' => "mysql:host={$host};dbname={$db}",
    'username' => $user,
    'password' => $password,
    'charset' => 'utf8mb4',
    'attributes' => $attributes,
    // Schema cache options (for production environment)
    //'enableSchemaCache' => true,
    //'schemaCacheDuration' => 60,
    //'schemaCache' => 'cache',
];
