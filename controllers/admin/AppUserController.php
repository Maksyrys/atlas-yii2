<?php
// Yii Gii, шаблон atlas. Изменения вносить в gii/crud или services.
namespace app\controllers\admin;

use app\models\AppUser;
use app\services\CrudController;

class AppUserController extends CrudController
{
    protected const MODEL = AppUser::class;

    public function actionIndex()
    {
        return $this->listing(AppUser::find());
    }

    public function actionView($id)
    {
        return $this->render('view', ['model'=>$this->record(compact('id'))]);
    }

    public function actionCreate()
    {
        return $this->edit(new AppUser());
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
