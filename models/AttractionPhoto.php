<?php

namespace app\models;

class AttractionPhoto extends \app\generated\models\AttractionPhoto
{
    public function rules()
    {
        return array_merge([['alt_text', 'trim'], ['sort_order', 'integer', 'min' => 0, 'max' => 2147483647]], parent::rules());
    }

    public function attributeLabels()
    {
        return ['alt_text' => 'Подпись', 'file_path' => 'Фотография', 'sort_order' => 'Порядок', 'attraction_id' => 'Объект'];
    }
}
