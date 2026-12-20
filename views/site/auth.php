<?php use yii\helpers\Html as H;
$this->title=$signup?'Регистрация':'Вход'; ?>
<div class="shell inner"><div class="panel narrow">
<h1><?= $this->title ?></h1>
<?php if ($error): ?><p class="alert alert-danger"><?= H::encode($error) ?></p><?php endif ?>
<?= H::beginForm($signup?'/signup':'/login','post',['class'=>'stack']) ?>
<label>Электронная почта<?= H::input('email','email',$email,['required'=>true,'maxlength'=>254,'autocomplete'=>'username']) ?></label>
<label>Пароль<input name="password" type="password" required autocomplete="<?= $signup?'new':'current' ?>-password"></label>
<?php if ($signup): ?><small>От 10 символов до 72 байт.</small><?php endif ?>
<button class="primary"><?= $signup?'Создать аккаунт':'Войти' ?></button>
<?= H::a($signup?'Уже есть аккаунт':'Зарегистрироваться',$signup?'/login':'/signup') ?>
<?= H::endForm() ?>
</div></div>
