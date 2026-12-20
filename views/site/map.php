<?php use yii\helpers\Html as H;
$this->title='Карта'; ?>
<div class="shell inner map-full"><a href="/">← В каталог</a>
<h1>Карта объектов</h1>
<?php if ($items): ?>
<?= app\widgets\Map::widget(['points'=>$items]) ?>
<p class="mt-3">Нажмите на круг с числом, чтобы приблизить группу, или на метку, чтобы открыть карточку.</p>
<?php foreach($items as $m): ?>
<div class="line listrow"><?= H::a(H::encode($m->name),'/attractions/'.$m->slug) ?>
<span><?= H::encode($m->latitude.', '.$m->longitude) ?></span></div>
<?php endforeach; else: ?><p>По выбранным условиям ничего не найдено.</p><?php endif ?>
</div>
