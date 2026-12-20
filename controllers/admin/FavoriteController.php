<?php
// Yii Gii, шаблон atlas. Изменения вносить в gii/crud или services.
namespace app\controllers\admin;

use app\models\Favorite;
use app\services\CrudController;

class FavoriteController extends CrudController
{
    protected const MODEL = Favorite::class;

    public function actionIndex()
    {
        return $this->listing(Favorite::find());
    }

    public function actionView($user_id, $attraction_id)
    {
        return $this->render('view', ['model'=>$this->record(compact('user_id', 'attraction_id'))]);
    }

    public function actionCreate()
    {
        return $this->edit(new Favorite());
    }

    public function actionUpdate($user_id, $attraction_id)
    {
        return $this->edit($this->record(compact('user_id', 'attraction_id')));
    }

    public function actionDelete($user_id, $attraction_id)
    {
        return $this->remove($this->record(compact('user_id', 'attraction_id')));
    }
}
