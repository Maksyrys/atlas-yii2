<?php
use yii\helpers\StringHelper;
$name = StringHelper::basename($generator->modelClass);
$signature = $generator->generateActionParams();
$keys = 'compact('.implode(', ',array_map(fn($k)=>var_export($k,true),$generator->modelClass::primaryKey())).')';
echo "<?php\n";
?>
// Yii Gii, шаблон atlas. Изменения вносить в gii/crud или services.
namespace app\controllers\admin;

use app\models\<?= $name ?>;
use app\services\CrudController;

class <?= $name ?>Controller extends CrudController
{
    protected const MODEL = <?= $name ?>::class;

    public function actionIndex()
    {
        return $this->listing(<?= $name ?>::find());
    }

    public function actionView(<?= $signature ?>)
    {
        return $this->render('view', ['model'=>$this->record(<?= $keys ?>)]);
    }

    public function actionCreate()
    {
        return $this->edit(new <?= $name ?>());
    }

    public function actionUpdate(<?= $signature ?>)
    {
        return $this->edit($this->record(<?= $keys ?>));
    }

    public function actionDelete(<?= $signature ?>)
    {
        return $this->remove($this->record(<?= $keys ?>));
    }
}
