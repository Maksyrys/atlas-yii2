<?php

namespace app\models;

class Favorite extends \app\generated\models\Favorite
{
    public function attributeLabels()
    {
        return ['user_id' => 'Пользователь', 'attraction_id' => 'Объект'];
    }
}
