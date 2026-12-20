<?php

namespace app\services;

use yii\helpers\Html;
use app\models\Region;
use app\models\Category;
use app\models\AppUser;
use app\models\Attraction;

class Ui
{
    public static function options($key)
    {
        return match($key) {
            'region_id' => Region::find()->orderBy('name')->select(['name', 'id'])->indexBy('id')->column(),
            'category_id' => Category::find()->orderBy('name')->select(['name', 'id'])->indexBy('id')->column(),
            'user_id' => AppUser::find()->orderBy('email')->select(['email', 'id'])->indexBy('id')->column(),
            'attraction_id' => Attraction::find()->orderBy('name')->select(['name', 'id'])->indexBy('id')->column(),
            'status' => Attraction::STATES,'role' => ['user' => 'Пользователь', 'admin' => 'Администратор'],
            'is_active' => [1 => 'Активен', 0 => 'Заблокирован'],
        };
    }

    public static function badge($status)
    {
        return Html::tag('span', Attraction::STATES[$status], ['class' => 'state ' . $status]);
    }

    public static function icon($name)
    {
        $path = match($name) {
            'logo' => 'M1 19 9 4l4 7 3-5 7 13z M6 10l3 3 2-2 2 2',
            'map' => 'M3 5l6-3 6 3 6-3v17l-6 3-6-3-6 3z M9 2v17 M15 5v17',
            'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0 M15 15l6 6',
            'pin' => 'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
            'person' => 'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0',
            'arrow' => 'M4 12h16 M13 5l7 7-7 7',
            'camera' => 'M3 7h4l2-3h6l2 3h4v13H3z M16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
        };
        return '<svg class="ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $path . '"/></svg>';
    }
}
