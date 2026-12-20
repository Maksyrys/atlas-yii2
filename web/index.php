<?php
if (PHP_SAPI === 'cli-server') {
    $uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
    $file = realpath(__DIR__.$uri);
    if ($file && is_file($file) && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)) {
        $path = str_replace('\\', '/', substr($file, strlen(__DIR__)));
        if (preg_match('~^/(?:img|lib|css|js|assets)/.+\.(css|js|woff2|png|jpe?g|svg|webp|ico|txt|map)$~iD', $path)) {
            return false;
        }
    }
    // Для запроса существующего файла встроенный сервер подставляет его путь вместо index.php.
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = __FILE__;
}
defined('YII_DEBUG') or define('YII_DEBUG',getenv('APP_DEBUG')==='1');
require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/vendor/yiisoft/yii2/Yii.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
(new yii\web\Application(require dirname(__DIR__).'/config/web.php'))->run();
