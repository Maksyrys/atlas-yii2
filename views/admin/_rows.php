<?php use yii\helpers\Html as H; use app\services\Ui;
$cols=match($type){
    'attraction'=>['Объект','Местность','Категория','Статус'],
    'app-user'=>['Электронная почта','Роль','Доступ'],
    'favorite'=>['Пользователь','Объект','Дата'],
    'attraction-photo'=>['Фотография','Объект','Порядок'],default=>['Название','Адрес']
}; ?>
<div class="table-wrap">
<table class="records">
<thead><tr><?php foreach($cols as $column): ?><th><?= $column ?></th><?php endforeach ?><th>Действие</th></tr></thead>
<tbody>
<?php foreach($items as $row):
$q=http_build_query($row->getPrimaryKey(true));
$base='/admin/'.$type;
$values=match($type){
    'attraction'=>[H::img($row->preview_path,['alt'=>'']).H::encode($row->name),H::encode($row->region->name),H::encode($row->category->name),Ui::badge($row->status)],
    'app-user'=>[H::encode($row->email),Ui::options('role')[$row->role],Ui::options('is_active')[(int)$row->is_active]],
    'favorite'=>[H::encode($row->user->email),H::encode($row->attraction->name),substr($row->created_at,0,10)],
    'attraction-photo'=>[H::img($row->file_path,['alt'=>'']).H::encode($row->alt_text),H::encode($row->attraction->name),(int)$row->sort_order],
    default=>[H::encode($row->name),H::encode($row->slug)]
}; ?>
<tr>
<?php foreach($values as $i=>$v): ?><td><?= $i===0?H::a($v,"$base/view?$q"):$v ?></td><?php endforeach ?>
<td><?= H::a('Изменить',"$base/update?$q") ?></td></tr>
<?php endforeach ?>
</tbody></table>
<?php if(!$items): ?><p class="empty">Записей нет.</p><?php endif ?>
</div>
