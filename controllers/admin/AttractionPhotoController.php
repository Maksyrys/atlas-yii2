<?php
// Yii Gii, шаблон atlas. Изменения вносить в gii/crud или services.
namespace app\controllers\admin;

use app\models\AttractionPhoto;
use app\services\CrudController;

class AttractionPhotoController extends CrudController
{
    protected const MODEL = AttractionPhoto::class;

    public function actionIndex()
    {
        return $this->listing(AttractionPhoto::find());
    }

    public function actionView($id)
    {
        return $this->render('view', ['model'=>$this->record(compact('id'))]);
    }

    public function actionCreate()
    {
        return $this->edit(new AttractionPhoto());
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
