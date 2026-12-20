<?php

namespace app\models;

class Attraction extends \app\generated\models\Attraction
{
    public const STATES = ['pending' => 'На проверке', 'published' => 'Опубликовано', 'rejected' => 'Отклонено'];

    public function rules()
    {
        return array_merge([
            [['name', 'description', 'slug'], 'trim'],
            ['name', 'string', 'min' => 3], ['description', 'string', 'min' => 50, 'max' => 10000],
            ['slug', 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            [['latitude', 'longitude'], 'match', 'pattern' => '/^-?\d{1,3}(?:\.\d{1,6})?$/D',
                'message' => 'Укажите координату с точностью до 6 знаков после точки.'],
            ['latitude', 'number', 'min' => -90, 'max' => 90],
            ['longitude', 'number', 'min' => -180, 'max' => 180],
            ['status', 'in', 'range' => array_keys(self::STATES)],
        ], parent::rules());
    }

    public function attributeLabels()
    {
        return ['region_id' => 'Местность', 'category_id' => 'Категория', 'name' => 'Название', 'slug' => 'Адрес',
            'description' => 'Описание', 'preview_path' => 'Превью', 'latitude' => 'Широта', 'longitude' => 'Долгота'];
    }

    public function getPhotos()
    {
        return $this->hasMany(AttractionPhoto::class, ['attraction_id' => 'id'])->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public static function validId(mixed $value): bool
    {
        return (is_string($value) || is_int($value))
            && preg_match('/^[1-9][0-9]{0,18}$/D', (string) $value)
            && filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    public static function catalog($filters = [])
    {
        $q = static::find()->with(['category', 'region'])->where(['status' => 'published']);
        foreach (['region_id', 'category_id'] as $key) {
            if (($filters[$key] ?? '') !== '') {
                $id = $filters[$key];
                if (!self::validId($id)) {
                    throw new \yii\web\BadRequestHttpException('Недопустимый идентификатор.');
                }
                $q->andWhere([$key => $id]);
            }
        }
        $text = $filters['q'] ?? '';
        if (!is_string($text) || !mb_check_encoding($text, 'UTF-8') || str_contains($text, chr(0)) || mb_strlen($text) > 160) {
            throw new \yii\web\BadRequestHttpException('Проверьте строку поиска.');
        }
        if (trim($text) !== '') {
            $q->andWhere(['ilike', 'name', trim($text)]);
        }
        return $q->orderBy(['id' => SORT_ASC]);
    }

    public function card()
    {
        return ['id' => (int)$this->id, 'name' => $this->name, 'slug' => $this->slug,
            'region' => $this->region->name, 'region_id' => (int)$this->region_id,
            'category' => $this->category->name, 'category_id' => (int)$this->category_id,
            'latitude' => (float)$this->latitude, 'longitude' => (float)$this->longitude,
            'preview' => $this->preview_path, 'url' => '/attractions/' . $this->slug];
    }
}
