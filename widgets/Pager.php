<?php

namespace app\widgets;

use yii\helpers\Html;

class Pager extends \yii\base\Widget
{
    public $pages;

    public function run()
    {
        $p = $this->pages;
        if ($p->pageCount < 2) {
            return '';
        }
        $out = '<nav class="pages" aria-label="Страницы">';
        for ($i = max(0, $p->page - 3);$i <= min($p->pageCount - 1, $p->page + 3);$i++) {
            $out .= Html::a($i + 1, $p->createUrl($i), ['class' => $i === $p->page ? 'primary' : 'light-btn']);
        }
        return $out . '</nav>';
    }
}
