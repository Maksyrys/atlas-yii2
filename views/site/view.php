<?php
use yii\helpers\Html as H;
use app\services\Ui;
$this->title=$model->name; ?>
<section class="shell inner">
<a href="/">← В каталог</a>
<div class="line"><h1><?= H::encode($model->name) ?></h1>
<?php if (Yii::$app->user->isGuest): ?><a class="light-btn" href="/login">Войти для добавления в избранное</a>
<?php else: ?><?= H::beginForm('/favorites/'.$model->id,'post') ?>
<?= H::hiddenInput('saved', $saved ? '0' : '1') ?>
<button class="light-btn"><?= $saved?'Убрать из избранного':'В избранное' ?></button><?= H::endForm() ?><?php endif ?></div>
<div class="actions mb-4"><a href="/attractions?region_id=<?= (int)$model->region_id ?>"><?= Ui::icon('pin') ?> <?= H::encode($model->region->name) ?></a>
<a href="/attractions?category_id=<?= (int)$model->category_id ?>"><?= H::encode($model->category->name) ?></a></div>
<?= app\widgets\Gallery::widget(['model'=>$model]) ?>
<div class="details">
<div><h2>Об объекте</h2><p><?= nl2br(H::encode($model->description)) ?></p>
<p class="region">GPS &nbsp; <?= H::encode($model->latitude.', '.$model->longitude) ?></p>
<?= H::a('Открыть в OpenStreetMap','https://www.openstreetmap.org/?mlat='.$model->latitude.'&mlon='.$model->longitude.'#map=12/'.$model->latitude.'/'.$model->longitude) ?></div>
<?= app\widgets\Map::widget(['points'=>[$model]]) ?></div>
</section>
