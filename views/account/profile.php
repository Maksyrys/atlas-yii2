<?php use yii\helpers\Html as H; $me=Yii::$app->user->identity; $this->title='Профиль'; ?>
<section class="shell inner"><h1>Личный кабинет</h1><p><?= H::encode($me->email) ?></p>
<div class="actions"><a href="/favorites" class="light-btn">Избранное</a><a href="/suggestions" class="light-btn">Мои предложения</a>
<a href="/suggestions/new" class="primary">Предложить объект</a>
<?= H::beginForm('/logout','post') ?><button class="light-btn">Выйти</button><?= H::endForm() ?></div></section>
