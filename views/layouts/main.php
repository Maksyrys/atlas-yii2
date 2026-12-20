<?php
use yii\helpers\Html as H;
use app\services\Ui;
use app\services\AdminBase;
app\assets\AppAsset::register($this);
$admin=$admin??false;
$me=Yii::$app->user->identity;
$path='/'.trim(Yii::$app->request->pathInfo,'/');
$menu=['/'=>'Каталог','/map'=>'Карта','/regions'=>'Местности','/categories'=>'Категории'];
if ($me) $menu['/favorites']='Избранное';
if ($me?->isAdmin) $menu['/admin']='Управление';
$this->beginPage(); ?>
<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= H::encode($this->title) ?> — <?= H::encode(Yii::$app->name) ?></title>
<link rel="icon" href="data:,">
<?php $this->head() ?></head>
<body class="<?= $admin?'admin':'public' ?>">
<?php $this->beginBody() ?>
<header class="top">
<nav class="navbar navbar-expand-lg navbar-light shell">
<a class="navbar-brand p-0" href="/"><?= Ui::icon('logo') ?><?= H::encode(Yii::$app->name) ?></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-label="Меню">☰</button>
<div class="collapse navbar-collapse" id="navbarCollapse">
<div class="navbar-nav mx-auto">
<?php foreach($menu as $url=>$text): $active=($path===$url||($url==='/admin' && $admin)||($url==='/' && str_starts_with($path,'/attractions')));?>
<a class="nav-item nav-link <?= $active?'active':'' ?>" href="<?= $url ?>"><?= $text ?></a>
<?php endforeach ?>
</div>
<a class="login-btn" href="<?= $me?'/profile':'/login' ?>"><?= Ui::icon('person') ?><?= $me?'Профиль':'Войти' ?></a>
</div></nav></header>
<?php if ($admin): ?>
<div class="board shell">
<aside><p class="eyebrow">Управление</p>
<?php foreach([''=>'Обзор']+AdminBase::NAMES as $entity=>$text):
$url='/admin'.($entity?'/'.$entity:''); ?>
<a class="<?= $path===$url || ($entity && str_starts_with($path,$url.'/'))?'selected':'' ?>" href="<?= $url ?>"><?= $text ?></a>
<?php endforeach ?></aside>
<?php endif ?>
<main>
<?php foreach(Yii::$app->session->getAllFlashes() as $key=>$message): ?>
<div class="shell"><div role="status" class="alert mt-3 alert-<?= H::encode($key) ?>"><?= H::encode($message) ?></div></div>
<?php endforeach ?>
<?= $content ?>
</main>
<?php if ($admin): ?></div><?php endif ?>
<footer><div class="shell line"><a class="brand-small" href="/"><?= Ui::icon('logo') ?> <?= H::encode(Yii::$app->name) ?></a>
<a href="/credits">Фотографии и источники</a>
<span>Designed by <a href="https://htmlcodex.com">HTML Codex</a></span></div></footer>
<?php $this->endBody() ?></body></html>
<?php $this->endPage() ?>
