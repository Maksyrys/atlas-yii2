<?php

namespace app\widgets;

use yii\helpers\Html;

class Gallery extends \yii\base\Widget
{
    public $model;

    public function run()
    {
        $pictures = [[$this->model->preview_path, $this->model->name]];
        foreach ($this->model->photos as $p) {
            $pictures[] = [$p->file_path, $p->alt_text];
        }
        $html = '<div class="gallery-grid">';
        foreach ($pictures as [$url,$text]) {
            $html .= Html::button(Html::img($url, ['alt' => $text]), ['class' => 'zoom', 'aria-label' => 'Увеличить — ' . $text]);
        }
        return $html . '</div><dialog id="viewer"><div class="viewer-content"><button type="button" class="close-gallery" aria-label="Закрыть">×</button><button type="button" data-shift="-1" aria-label="Назад">‹</button><figure><img alt=""><figcaption></figcaption></figure><button type="button" data-shift="1" aria-label="Вперёд">›</button></div></dialog>';
    }
}
