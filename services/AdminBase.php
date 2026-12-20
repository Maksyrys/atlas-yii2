<?php

namespace app\services;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

abstract class AdminBase extends \yii\web\Controller
{
    public const NAMES = [
        'attraction' => 'Объекты', 'attraction-photo' => 'Фотографии', 'region' => 'Местности',
        'category' => 'Категории', 'app-user' => 'Пользователи', 'favorite' => 'Избранное',
    ];
    public $layout = 'admin';

    public function behaviors()
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [[
                'allow' => true, 'roles' => ['@'], 'matchCallback' => fn () => Yii::$app->user->identity->isAdmin,
            ]]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => [
                'delete' => ['POST'], 'index' => ['GET'], 'view' => ['GET'], 'create' => ['GET', 'POST'], 'update' => ['GET', 'POST'],
            ]],
        ];
    }
}
