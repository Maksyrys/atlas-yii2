<?php

$secret = trim(file_get_contents(__DIR__.'/../runtime/cookie.key'));
if (strlen($secret) < 40) {
    throw new RuntimeException('Сначала выполните php yii setup.');
}
return [
    'id' => 'atlas', 'name' => 'Высота', 'basePath' => dirname(__DIR__), 'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'components' => [
        'db' => require __DIR__.'/db.php',
        'request' => ['cookieValidationKey' => $secret, 'enableCsrfValidation' => true],
        'user' => ['identityClass' => app\models\AppUser::class, 'loginUrl' => ['site/login']],
        'session' => ['savePath' => '@runtime','name' => 'atlas_sid','cookieParams' => ['httpOnly' => true,'sameSite' => 'Lax']],
        'errorHandler' => ['errorAction' => 'site/error'],
        'urlManager' => [
            'enablePrettyUrl' => true, 'showScriptName' => false, 'enableStrictParsing' => true,
            'rules' => [
                '' => 'site/index',
                'attractions' => 'site/index',
                'attractions/<slug:[a-z0-9-]+>' => 'site/view',
                '<action:regions|categories|map|login|signup|logout|credits>' => 'site/<action>',
                '<action:favorites|profile|suggestions>' => 'account/<action>',
                'suggestions/new' => 'account/new',
                'suggestions/<id:\d+>/edit' => 'account/edit',
                'favorites/<id:\d+>' => 'account/toggle',
                'admin' => 'admin/index',
                'admin/<entity:region|category|app-user|attraction|favorite|attraction-photo>' => 'admin/<entity>/index',
                'admin/<entity:region|category|app-user|attraction|favorite|attraction-photo>/<action:create|view|update|delete>' => 'admin/<entity>/<action>',
                'api/attractions' => 'api/index',
                'api/attractions/<id:\d+>' => 'api/view',
                'api/<action:regions|categories|map>' => 'api/<action>',
            ],
        ],
    ],
];
