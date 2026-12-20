<?php
use app\services\Ui;
use yii\helpers\Html as H;
$this->title='Каталог достопримечательностей';
$home=!array_filter($filters) && Yii::$app->request->pathInfo==='';
if ($home): ?>
<section class="carousel-header">
<div class="carousel slide" id="landscapes" data-bs-interval="false">
<div class="carousel-inner">
<?php foreach([['elbrus3','Эльбрус, Кавказ'],['ai0','Ай-Петри, Крым'],['ushba3','Ушба, Кавказ']] as $i=>[$foto,$label]): ?>
<div class="carousel-item <?= $i===0?'active':'' ?>">
<img src="/img/<?= $foto ?>.jpg" alt="<?= $label ?>">
<div class="carousel-caption"><span><?= Ui::icon('pin') ?> <?= $label ?></span></div>
</div>
<?php endforeach ?></div>
<div class="hero-copy shell"><p class="eyebrow">Природные памятники и перевалы</p>
<h1>Крым и Кавказ</h1>
<div class="arrows"><button type="button" data-bs-target="#landscapes" data-bs-slide="prev" aria-label="Назад"><?= Ui::icon('arrow') ?></button>
<button type="button" data-bs-target="#landscapes" data-bs-slide="next" aria-label="Вперёд"><?= Ui::icon('arrow') ?></button></div>
</div></div></section>
<?php endif ?>
<section class="shell catalog <?= $home?'home':'inner' ?>" id="catalog">
<?php if (!$home): ?><a href="/">← На главную</a><h1>Каталог</h1><?php endif ?>
<form class="searchbar" method="get" action="/attractions">
<label><span>Название</span><span class="inputwrap"><?= Ui::icon('search') ?><?= H::textInput('q',$filters['q']??'',['placeholder'=>'Например, Эльбрус','maxlength'=>160]) ?></span></label>
<?php foreach (['region_id'=>['Местность','Все местности'],'category_id'=>['Категория','Все категории']] as $field=>[$label,$prompt]): ?>
<label><span><?= $label ?></span><?= H::dropDownList($field,$filters[$field]??'',Ui::options($field),['prompt'=>$prompt]) ?></label>
<?php endforeach ?>
<button class="primary" type="submit">Найти <?= Ui::icon('arrow') ?></button>
</form>
<div class="line section-head">
<h2><?= $home?'Достопримечательности':'Результаты поиска' ?> <small><?= $data->totalCount ?></small></h2>
<div class="actions">
<?php if (!$home): ?><a href="/">Сбросить</a><?php endif ?>
<?= H::a(Ui::icon('map').' На карте','/map?'.http_build_query(array_intersect_key($filters,array_flip(['q','region_id','category_id']))),['class'=>'light-btn']) ?>
</div></div>
<?= $this->render('_cards',['items'=>$data->models]) ?>
<?= app\widgets\Pager::widget(['pages'=>$data->pagination]) ?>
</section>
