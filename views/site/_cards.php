<?php use yii\helpers\Html as H; use app\services\Ui; ?>
<div class="cards">
<?php foreach($items as $item): ?>
<a class="place" href="/attractions/<?= H::encode($item->slug) ?>">
<div class="photo"><?= H::img($item->preview_path,['alt'=>$item->name,'loading'=>'lazy']) ?>
<span class="kind"><?= H::encode($item->category->name) ?></span></div>
<div class="line"><div><h3><?= H::encode($item->name) ?></h3>
<span class="region"><?= Ui::icon('pin') ?><?= H::encode($item->region->name) ?></span></div>
<span class="expand"><?= Ui::icon('arrow') ?></span></div></a>
<?php endforeach ?>
</div>
<?php if (!$items): ?><p class="empty">Здесь пока нет объектов. <a href="/">Открыть весь каталог</a></p><?php endif ?>
