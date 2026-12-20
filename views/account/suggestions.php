<?php use app\services\Ui; use yii\helpers\Html as H; $this->title='Мои предложения'; ?>
<div class="shell inner"><div class="line"><h1>Мои предложения</h1><a href="/suggestions/new" class="primary">Предложить объект</a></div>
<?php foreach($items as $item): ?>
<div class="line listrow"><b><?= H::encode($item->name) ?></b><?= Ui::badge($item->status) ?>
<?= $item->status==='published'?H::a('Открыть','/attractions/'.$item->slug):H::a('Изменить','/suggestions/'.$item->id.'/edit') ?></div>
<?php endforeach; if (!$items): ?><p>Вы пока не предлагали объекты.</p><?php endif ?></div>
