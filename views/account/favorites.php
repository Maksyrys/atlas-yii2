<?php $this->title='Избранное'; ?>
<div class="shell inner"><a href="/profile">← В профиль</a><h1>Избранное</h1>
<?= $this->render('/site/_cards',compact('items')) ?></div>
