<?php

namespace app\controllers;

use Yii;
use app\models\Favorite;
use app\models\Attraction;
use app\services\Editor;
use yii\web\NotFoundHttpException;

class AccountController extends \yii\web\Controller
{
    public function behaviors()
    {
        return [
            'access' => ['class' => \yii\filters\AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
            'verbs' => ['class' => \yii\filters\VerbFilter::class, 'actions' => ['toggle' => ['POST']]],
        ];
    }

    public function actionProfile()
    {
        return $this->render('profile');
    }

    public function actionFavorites()
    {
        $ids = Favorite::find()->select('attraction_id')->where(['user_id' => Yii::$app->user->id]);
        return $this->render('favorites', ['items' => Attraction::catalog()->andWhere(['id' => $ids])->all()]);
    }

    public function actionToggle($id)
    {
        if (!Attraction::validId($id)) {
            throw new NotFoundHttpException();
        }
        $m = Attraction::catalog()->andWhere(['id' => $id])->one() ?? throw new NotFoundHttpException();
        $key = ['user_id' => Yii::$app->user->id, 'attraction_id' => $id];
        $choice = Yii::$app->request->post('saved');
        if ($choice === '1') {
            Yii::$app->db->createCommand()->upsert('favorite', $key, false)->execute();
        } elseif ($choice === '0') {
            Favorite::deleteAll($key);
        } else {
            throw new \yii\web\BadRequestHttpException('Укажите действие с избранным.');
        }
        return $this->redirect('/attractions/' . $m->slug);
    }

    public function actionSuggestions()
    {
        $items = Attraction::find()->where(['author_id' => Yii::$app->user->id])->orderBy(['updated_at' => SORT_DESC])->all();
        return $this->render('suggestions', compact('items'));
    }

    public function actionNew()
    {
        return $this->edit(new Attraction());
    }

    public function actionEdit($id)
    {
        if (!Attraction::validId($id)) {
            throw new NotFoundHttpException();
        }
        $item = Attraction::findOne(['id' => $id, 'author_id' => Yii::$app->user->id, 'status' => ['pending', 'rejected']]);
        if (!$item) {
            throw new NotFoundHttpException('Заявка недоступна.');
        }
        return $this->edit($item);
    }

    private function edit($model)
    {
        if (Yii::$app->request->isPost && (new Editor())->save($model, true)) {
            Yii::$app->session->setFlash('success', 'Карточка отправлена на проверку.');
            return $this->redirect('/suggestions');
        }
        return $this->render('/admin/form', ['model' => $model, 'suggest' => true]);
    }
}
