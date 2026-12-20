<?php

return [
    'class' => yii\db\Connection::class,
    'dsn' => getenv('DB_DSN') ?: 'pgsql:host=127.0.0.1;port=5432;dbname=atlas',
    'username' => getenv('DB_USER') ?: 'atlas',
    'password' => getenv('DB_PASSWORD') ?: 'atlas_local',
    'charset' => 'utf8',
];
