<?php use yii\helpers\Html as H;
$this->title=$title; ?>
<section class="shell inner"><a href="/">← В каталог</a><h1><?= $title ?></h1>
<div class="cards">
<?php foreach ($entries as $entry): ?>
<a class="place" href="/attractions?<?= $field ?>=<?= (int)$entry['id'] ?>">
<?php if ($entry['preview_path']): ?><div class="photo"><?= H::img($entry['preview_path'],['alt'=>$entry['name']]) ?></div><?php endif ?>
<div class="line"><h3><?= H::encode($entry['name']) ?></h3><span><?= (int)$entry['total'] ?> →</span></div></a>
<?php endforeach ?>
</div></section>
