<?php
$this->title='Панель управления'; ?>
<div class="line"><h1>Обзор каталога</h1><a class="primary" href="/admin/attraction/create">+ Добавить объект</a></div>
<div class="stats">
<?php foreach($stats as $name=>[$link,$n]): ?><a href="/admin/<?= $link ?>"><span><?= $name ?></span><strong><?= $n ?></strong></a><?php endforeach ?>
</div>
<div class="line mb-3"><h2>Последние изменения</h2><a href="/admin/attraction?status=pending">На проверке →</a></div>
<?= $this->render('/admin/_rows',['items'=>$items,'type'=>'attraction']) ?>
