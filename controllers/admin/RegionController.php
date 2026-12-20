<?php
// Yii Gii, шаблон atlas. Изменения вносить в gii/crud или services.
namespace app\controllers\admin;

use app\models\Region;
use app\services\CrudController;

class RegionController extends CrudController
{
    protected const MODEL = Region::class;

    public function actionIndex()
    {
        return $this->listing(Region::find());
    }

    public function actionView($id)
    {
        return $this->render('view', ['model'=>$this->record(compact('id'))]);
    }

    public function actionCreate()
    {
        return $this->edit(new Region());
    }

    public function actionUpdate($id)
    {
        return $this->edit($this->record(compact('id')));
    }

    public function actionDelete($id)
    {
        return $this->remove($this->record(compact('id')));
    }
}
