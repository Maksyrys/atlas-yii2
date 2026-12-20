<?php

$secret = trim(file_get_contents(__DIR__ . '/../runtime/cookie.key'));
if (strlen($secret) < 40) {
    throw new RuntimeException('Сначала выполните php yii setup.');
}
return [
    'id' => 'atlas', 'name' => 'Атлас', 'basePath' => dirname(__DIR__), 'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'components' => [
        'response' => [
            'on beforeSend' => static function ($event) {
                $response = $event->sender;
                if ($response->statusCode < 400 || !str_starts_with(Yii::$app->request->pathInfo, 'api/')) {
                    return;
                }
                $response->format = yii\web\Response::FORMAT_JSON;
                $response->data = [
                    'status' => $response->statusCode,
                    'message' => $response->statusCode >= 500
                        ? 'Ошибка обработки запроса.'
                        : ($response->data['message'] ?? 'Запрос не выполнен.'),
                ];
            },
        ],
        'db' => require __DIR__ . '/db.php',
        'request' => ['cookieValidationKey' => $secret, 'enableCsrfValidation' => true],
        'user' => ['identityClass' => app\models\AppUser::class, 'loginUrl' => ['site/login']],
        'session' => ['savePath' => '@runtime', 'name' => 'atlas_sid', 'cookieParams' => ['httpOnly' => true, 'sameSite' => 'Lax']],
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
                'uploads/<filename:[a-f0-9]{32}\.(?:jpe?g|png|webp)>' => 'media/image',
                'api/attractions' => 'api/index',
                'api/attractions/<id:\d+>' => 'api/view',
                'api/<action:regions|categories|map>' => 'api/<action>',
            ],
        ],
    ],
];
