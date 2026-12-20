<?php

namespace app\models;

class Category extends \app\generated\models\Category
{
    public function rules()
    {
        return array_merge([[['name', 'slug'], 'trim'], ['name', 'string', 'min' => 2],
            ['slug', 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D']], parent::rules());
    }

    public function attributeLabels()
    {
        return ['name' => 'Название', 'slug' => 'Адрес'];
    }
}
