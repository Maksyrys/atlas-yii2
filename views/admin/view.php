<?php
use app\services\{Editor,Ui};
use yii\helpers\Html as H;
$c=$this->context; $this->title=$c->label;
$q=http_build_query($model->getPrimaryKey(true));
$labels=['name'=>'Название','email'=>'Почта','role'=>'Роль','is_active'=>'Доступ','slug'=>'Адрес','description'=>'Описание',
    'latitude'=>'Широта','longitude'=>'Долгота','status'=>'Статус','region_id'=>'Местность','category_id'=>'Категория',
    'attraction_id'=>'Объект','user_id'=>'Пользователь','sort_order'=>'Порядок','alt_text'=>'Подпись'];
?>
<a href="<?= $c->baseUrl ?>">← <?= $c->label ?></a>
<div class="line"><h1>Просмотр записи</h1>
<?= H::a('Изменить',$c->baseUrl.'/update?'.$q,['class'=>'primary']) ?></div>
<div class="panel">
<?php if ($model instanceof app\models\Attraction): ?>
<div class="actions mb-3"><?= H::img($model->preview_path,['class'=>'thumb','alt'=>$model->name]) ?>
<?php foreach ($model->photos as $photo): ?>
<?= H::a(H::img($photo->file_path,['class'=>'thumb','alt'=>$photo->alt_text]),'/admin/attraction-photo/update?id='.$photo->id) ?>
<?php endforeach ?>
<a href="/admin/attraction-photo?attraction_id=<?= (int)$model->id ?>">Управление галереей</a></div>
<?php if($model->author): ?><p>Автор предложения — <?= H::encode($model->author->email) ?></p><?php endif ?>
<?php elseif ($model instanceof app\models\AttractionPhoto): ?>
<?= H::img($model->file_path,['class'=>'detail-photo','alt'=>$model->alt_text]) ?>
<?php endif ?>
<dl><?php foreach(Editor::fields($model) as $key):
$v=$model->$key;
if (in_array($key,['category_id','region_id','attraction_id','user_id','role','status','is_active'],true)) $v=Ui::options($key)[is_bool($v)?(int)$v:$v]??'—';
?>
<dt><?= $labels[$key] ?></dt><dd><?= nl2br(H::encode($v)) ?></dd>
<?php endforeach ?></dl>
<?= H::beginForm($c->baseUrl.'/delete?'.$q,'post',['data-confirm'=>'Удалить запись? Это действие нельзя отменить.']) ?>
<?= H::hiddenInput('revision', app\services\Revision::token($model)) ?>
<button class="light-btn danger">Удалить запись</button><?= H::endForm() ?></div>
