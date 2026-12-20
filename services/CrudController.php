<?php

namespace app\services;

use Yii;
use app\models\Attraction;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

abstract class CrudController extends AdminBase
{
    public function getEntity()
    {
        return basename($this->id);
    }

    public function getLabel()
    {
        return self::NAMES[$this->entity];
    }

    public function getBaseUrl()
    {
        return '/admin/' . $this->entity;
    }

    protected function record(array $keys)
    {
        foreach ($keys as $v) {
            if (!Attraction::validId($v)) {
                throw new NotFoundHttpException('Запись не найдена.');
            }
        }
        return (static::MODEL)::findOne($keys) ?? throw new NotFoundHttpException('Запись не найдена.');
    }

    protected function listing($query)
    {
        $type = $this->entity;
        $filters = Yii::$app->request->get();
        $q = $filters['q'] ?? '';
        if (!is_string($q) || !mb_check_encoding($q, 'UTF-8') || str_contains($q, chr(0)) || mb_strlen($q) > 254) {
            throw new BadRequestHttpException();
        }
        $column = match($type) {
            'app-user' => 'email','attraction-photo' => 'alt_text','favorite' => null,default => 'name'
        };
        if ($q !== '' && $column) {
            $query->andWhere(['ilike', $column, $q]);
        }
        foreach (['region_id', 'category_id', 'status', 'attraction_id', 'user_id', 'role'] as $name) {
            $input = $filters[$name] ?? '';
            if ($input !== '' && in_array($name, Editor::fields(new (static::MODEL)()), true)) {
                if (!is_string($input) || (str_ends_with($name, '_id') && !Attraction::validId($input))) {
                    throw new BadRequestHttpException();
                }
                if (in_array($name, ['role', 'status'], true) && !isset(Ui::options($name)[$input])) {
                    throw new BadRequestHttpException('Недопустимый параметр фильтра.');
                }
                $query->andWhere([$name => $input]);
            }
        }
        $links = match($type) {
            'attraction' => ['region', 'category'],'attraction-photo' => ['attraction'],'favorite' => ['user', 'attraction'],default => []
        };
        if (!in_array($filters['sort'] ?? 'new', ['new', 'name'], true)) {
            throw new BadRequestHttpException('Неизвестный порядок сортировки.');
        }
        $query->with($links);
        $sort = ($column && ($filters['sort'] ?? '') === 'name') ? [$column => SORT_ASC] :
            ($type === 'favorite' ? ['created_at' => SORT_DESC] : ['id' => SORT_DESC]);
        $data = new \yii\data\ActiveDataProvider(['query' => $query->orderBy($sort), 'pagination' => ['pageSize' => 10], 'sort' => false]);
        return $this->render('index', compact('data', 'filters'));
    }

    protected function edit($model)
    {
        if ($model->isNewRecord) {
            $model->loadDefaultValues();
            $parent = Yii::$app->request->get('attraction_id');
            if ($model instanceof \app\models\AttractionPhoto && Attraction::validId($parent)) {
                $model->attraction_id = $parent;
            }
        }
        if (Yii::$app->request->isPost && (new Editor())->save($model)) {
            Yii::$app->session->setFlash('success', 'Изменения сохранены.');
            return $this->redirect($this->baseUrl . '/view?' . http_build_query($model->getPrimaryKey(true)));
        }
        return $this->render('form', compact('model'));
    }

    protected function remove($model)
    {
        if ((new Editor())->save($model, false, true)) {
            Yii::$app->session->setFlash('success', 'Запись удалена.');
        } else {
            Yii::$app->session->setFlash('danger', implode(' ', $model->firstErrors));
        }
        return $this->redirect($this->baseUrl);
    }
}
