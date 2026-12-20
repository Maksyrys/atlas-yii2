<?php

namespace app\services;

use Yii;
use yii\web\{BadRequestHttpException,NotFoundHttpException};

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
        return '/admin/'.$this->entity;
    }
    protected function record(array $keys)
    {
        foreach ($keys as $v) {
            if (!filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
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
        if (!is_string($q)) {
            throw new BadRequestHttpException();
        }
        $column = match($type) {
            'app-user' => 'email','attraction-photo' => 'alt_text','favorite' => null,default => 'name'
        };
        if ($q !== '' && $column) {
            $query->andWhere(['ilike',$column,$q]);
        }
        foreach (['region_id','category_id','status','attraction_id','user_id','role'] as $name) {
            $input = $filters[$name] ?? '';
            if ($input !== '' && in_array($name, Editor::fields(new (static::MODEL)()), true)) {
                if (!is_string($input) || (str_ends_with($name, '_id') && !ctype_digit($input))) {
                    throw new BadRequestHttpException();
                }
                $query->andWhere([$name => $input]);
            }
        }
        $links = match($type) {
            'attraction' => ['region','category'],'attraction-photo' => ['attraction'],'favorite' => ['user','attraction'],default => []
        };
        $query->with($links);
        $sort = ($column && ($filters['sort'] ?? '') === 'name') ? [$column => SORT_ASC] :
            ($type === 'favorite' ? ['created_at' => SORT_DESC] : ['id' => SORT_DESC]);
        $data = new \yii\data\ActiveDataProvider(['query' => $query->orderBy($sort),'pagination' => ['pageSize' => 10],'sort' => false]);
        return $this->render('index', compact('data', 'filters'));
    }
    protected function edit($model)
    {
        if ($model->isNewRecord) {
            $model->loadDefaultValues();
        }
        if (Yii::$app->request->isPost && (new Editor())->save($model)) {
            Yii::$app->session->setFlash('success', 'Изменения сохранены.');
            return $this->redirect($this->baseUrl.'/view?'.http_build_query($model->getPrimaryKey(true)));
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
