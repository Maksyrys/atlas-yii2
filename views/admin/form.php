<?php
use yii\helpers\Html as H;
use app\services\{Editor,Ui};
use app\models\{Attraction,AttractionPhoto,AppUser};
$suggest=$suggest??false;
$c=$this->context; $new=$model->isNewRecord;
$back=$suggest?'/suggestions':$c->baseUrl;
$this->title=$suggest?($new?'Предложить объект':'Изменить предложение'):($new?'Добавление записи':'Редактирование');
$fields=Editor::fields($model);
$choices=['role'=>'Роль','is_active'=>'Доступ','region_id'=>'Местность','category_id'=>'Категория',
    'status'=>'Статус публикации','user_id'=>'Пользователь','attraction_id'=>'Объект'];
?>
<div class="<?= $suggest?'shell inner':'' ?>">
<a href="<?= $back ?>">← <?= $suggest?'Мои предложения':$c->label ?></a>
<h1><?= $this->title ?></h1>
<?php if (!$new && !$suggest && $model instanceof Attraction): ?>
<p>Автор — <?= H::encode($model->author?->email ?? 'учётная запись удалена') ?>.
<a href="/admin/attraction-photo?attraction_id=<?= (int)$model->id ?>">Фотографии объекта</a></p>
<?php endif ?>
<?php if($model->hasErrors()): ?>
<div class="alert alert-danger" role="alert">
<?php foreach($model->firstErrors as $error): ?><div><?= H::encode($error) ?></div><?php endforeach ?>
<?php if($model instanceof Attraction || $model instanceof AttractionPhoto): ?>При повторной отправке выберите файлы заново.<?php endif ?>
</div><?php endif ?>
<?= H::beginForm(Yii::$app->request->url,'post',['class'=>'panel edit-grid','enctype'=>'multipart/form-data']) ?>
<?php if (!$new) echo H::hiddenInput('revision', app\services\Revision::token($model)); ?>
<?php foreach($fields as $key):
if ($suggest && in_array($key,['slug','status'],true)) continue;
$v=$model->$key;
$options=['id'=>$key,'required'=>true];
$full=in_array($key,['name','description','alt_text','email'],true);
?>
<label class="<?= $full?'wide':'' ?>"><?= H::encode($choices[$key]??$model->getAttributeLabel($key)) ?>
<?php if (isset($choices[$key])): ?>
<?= H::dropDownList($key,is_bool($v)?(int)$v:$v,Ui::options($key),$options+($v===null?['prompt'=>'Выбрать']:[])) ?>
<?php elseif ($key==='description'): ?>
<?= H::textarea($key,$v,$options+['rows'=>4,'minlength'=>50,'maxlength'=>10000,'placeholder'=>'От 50 до 10 000 символов']) ?>
<?php else:
if ($key==='slug') $options+=['pattern'=>'[a-z0-9]+(?:\x2D[a-z0-9]+)*','placeholder'=>'Например, gornaya-reka'];
if ($key==='sort_order') $options+=['min'=>0];
if (in_array($key,['latitude','longitude'])) $options+=['inputmode'=>'decimal','placeholder'=>'До 6 знаков после запятой'];
?>
<?= H::input(match($key){'email'=>'email','sort_order'=>'number',default=>'text'},$key,$v,$options) ?>
<?php endif ?></label>
<?php endforeach ?>
<?php if($model instanceof AppUser): ?>
<label class="wide">Пароль <?= $new?'':'(оставьте пустым, чтобы сохранить текущий)' ?>
<input name="password" type="password" autocomplete="new-password" minlength="10" <?= $new?'required':'' ?>></label>
<?php endif ?>
<?php if($model instanceof Attraction): ?>
<div class="wide"><p>Выберите точку на карте или введите координаты вручную.</p>
<?= app\widgets\Map::widget(['points'=>[$model],'editable'=>true]) ?></div>
<?php endif ?>
<?php if($model instanceof Attraction || $model instanceof AttractionPhoto):
$url=$model instanceof Attraction?$model->preview_path:$model->file_path; ?>
<div class="wide"><small>JPG, PNG или WebP до 5 МБ на файл. <?= $new?($model instanceof Attraction?'Оба поля обязательны для нового объекта.':'Выберите один файл.'):'Загружайте только новые снимки.' ?></small></div>
<label><?= $model instanceof Attraction?'Превью':'Фотография' ?>
<input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $new?'required':'' ?>>
<span class="previews"><?php if ($url): ?><?= H::img($url,['class'=>'thumb','alt'=>'Текущее изображение']) ?><?php endif ?></span></label>
<?php if($model instanceof Attraction): ?>
<label>Дополнительные фотографии (до 10 за раз)
<input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" <?= $new?'required':'' ?>>
<span class="previews"><?php if (!$new) foreach ($model->photos as $p) echo H::img($p->file_path,['class'=>'thumb','alt'=>$p->alt_text]); ?></span></label>
<?php endif; endif ?>
<div class="wide actions"><button class="primary"><?= $suggest?'Отправить на проверку':'Сохранить' ?></button><a href="<?= $back ?>">Отмена</a></div>
<?= H::endForm() ?></div>
