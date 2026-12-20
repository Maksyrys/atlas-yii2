<?php

namespace app\controllers;

use Yii;
use app\models\{Attraction,Region,Category};
use yii\web\{Response,BadRequestHttpException,NotFoundHttpException};

class ApiController extends \yii\web\Controller
{
    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isGet) {
            throw new \yii\web\MethodNotAllowedHttpException('Допустим GET.');
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $args = Yii::$app->request->get();
        $query = Attraction::catalog($args);
        $page = filter_var($args['page'] ?? 1, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 12, FILTER_VALIDATE_INT);
        if ($page < 1 || $page > 100000 || $limit < 1 || $limit > 50) {
            throw new BadRequestHttpException('Проверьте page и limit (от 1 до 50).');
        }
        $total = (int)$query->count();
        $items = array_map(fn ($m) => $m->card(), $query->offset(($page - 1) * $limit)->limit($limit)->all());
        return compact('items', 'total', 'page', 'limit');
    }

    public function actionView($id)
    {
        if (!filter_var($id, FILTER_VALIDATE_INT)) {
            throw new NotFoundHttpException('Объект не найден.');
        }
        $m = Attraction::catalog()->andWhere(['id' => $id])->one() ?? throw new NotFoundHttpException('Объект не найден.');
        return $m->card() + ['description' => $m->description,'photos' => array_map(
            fn ($p) => ['url' => $p->file_path,'alt' => $p->alt_text,'order' => (int)$p->sort_order],
            $m->photos
        )];
    }

    public function actionRegions()
    {
        return Region::find()->select(['id','name','slug'])->orderBy('id')->asArray()->all();
    }
    public function actionCategories()
    {
        return Category::find()->select(['id','name','slug'])->orderBy('id')->asArray()->all();
    }
    public function actionMap()
    {
        return ['type' => 'FeatureCollection','features' => array_map(fn ($m) => [
            'type' => 'Feature','id' => (int)$m->id,
            'geometry' => ['type' => 'Point','coordinates' => [(float)$m->longitude,(float)$m->latitude]],
            'properties' => ['name' => $m->name,'url' => '/attractions/'.$m->slug],
        ], Attraction::catalog(Yii::$app->request->get())->all())];
    }
}
