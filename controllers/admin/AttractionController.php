<?php
// Yii Gii, шаблон atlas. Изменения вносить в gii/crud или services.
namespace app\controllers\admin;

use app\models\Attraction;
use app\services\CrudController;

class AttractionController extends CrudController
{
    protected const MODEL = Attraction::class;

    public function actionIndex()
    {
        return $this->listing(Attraction::find());
    }

    public function actionView($id)
    {
        return $this->render('view', ['model'=>$this->record(compact('id'))]);
    }

    public function actionCreate()
    {
        return $this->edit(new Attraction());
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
