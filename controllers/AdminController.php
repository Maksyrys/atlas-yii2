<?php

namespace app\controllers;

use app\models\Attraction;
use app\models\AttractionPhoto;

class AdminController extends \app\services\AdminBase
{
    public function actionIndex()
    {
        $stats = [
            'Все объекты' => ['attraction', Attraction::find()->count()],
            'На проверке' => ['attraction?status=pending', Attraction::find()->where(['status' => 'pending'])->count()],
            'Опубликовано' => ['attraction?status=published', Attraction::catalog()->count()],
            'Фотографии' => ['attraction-photo', AttractionPhoto::find()->count()],
        ];
        $items = Attraction::find()->with(['region', 'category'])->orderBy(new \yii\db\Expression("CASE WHEN status='pending' THEN 0 ELSE 1 END, updated_at DESC, id DESC"))->limit(8)->all();
        return $this->render('dashboard', compact('stats', 'items'));
    }
}
