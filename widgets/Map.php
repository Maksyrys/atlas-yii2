<?php

namespace app\widgets;

use yii\helpers\Html;
use yii\helpers\Json;

class Map extends \yii\base\Widget
{
    public array $points = [];
    public bool $editable = false;

    public function run()
    {
        $markers = [];
        foreach ($this->points as $m) {
            if (!is_numeric($m->latitude) || !is_numeric($m->longitude)) {
                continue;
            }
            $markers[] = [(float)$m->latitude, (float)$m->longitude, $m->name, '/attractions/' . $m->slug];
        }
        return Html::tag('div', '', ['class' => 'atlas-map', 'data-markers' => Json::encode($markers),
            'data-edit' => (int)$this->editable, 'aria-label' => 'Карта объектов', 'id' => $this->id]);
    }
}
