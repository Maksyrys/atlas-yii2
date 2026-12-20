<?php
use app\services\Ui;
use yii\helpers\Html as H;
$c=$this->context; $type=$c->entity; $this->title=$c->label;
$choices=match($type){
    'attraction'=>['status'=>'Все статусы','region_id'=>'Все местности','category_id'=>'Все категории'],
    'app-user'=>['role'=>'Все роли'],'attraction-photo'=>['attraction_id'=>'Все объекты'],
    'favorite'=>['attraction_id'=>'Все объекты','user_id'=>'Все пользователи'],default=>[]
}; ?>
<div class="line"><h1><?= $c->label ?> <small><?= $data->totalCount ?></small></h1>
<a class="primary" href="<?= $c->baseUrl ?>/create<?= $type === 'attraction-photo' && !empty($filters['attraction_id']) ? '?attraction_id=' . (int) $filters['attraction_id'] : '' ?>">+ Добавить</a></div>
<form class="filter panel actions" action="<?= $c->baseUrl ?>">
<?php if($type!=='favorite'): ?>
<?= H::textInput('q',$filters['q']??'',['placeholder'=>'Поиск','aria-label'=>'Поиск']) ?>
<?php endif; foreach ($choices as $key=>$prompt): ?>
<?= H::dropDownList($key,$filters[$key]??'',Ui::options($key),['prompt'=>$prompt,'aria-label'=>$prompt]) ?>
<?php endforeach; if ($type!=='favorite'): ?>
<?= H::dropDownList('sort',$filters['sort']??'',['new'=>'Сначала новые','name'=>'По алфавиту'],['aria-label'=>'Сортировка']) ?>
<?php endif ?>
<button class="light-btn">Применить</button><a href="<?= $c->baseUrl ?>">Сбросить</a>
</form>
<?= $this->render('/admin/_rows',['items'=>$data->models,'type'=>$type]) ?>
<?= app\widgets\Pager::widget(['pages'=>$data->pagination]) ?>
