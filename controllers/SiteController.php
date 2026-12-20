<?php

namespace app\controllers;

use Yii;
use app\models\Attraction;
use app\models\Category;
use app\models\Region;
use app\models\Favorite;
use app\models\AppUser;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SiteController extends \yii\web\Controller
{
    public function behaviors()
    {
        return ['verbs' => ['class' => \yii\filters\VerbFilter::class, 'actions' => ['logout' => ['POST']]]];
    }

    public function actionIndex()
    {
        $filters = Yii::$app->request->get();
        $query = Attraction::catalog($filters);
        if (($filters['order'] ?? '') === 'name') {
            $query->orderBy(['name' => SORT_ASC]);
        }
        $data = new \yii\data\ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => 9], 'sort' => false]);
        return $this->render('index', compact('data', 'filters'));
    }

    public function actionView($slug)
    {
        $model = Attraction::catalog()->andWhere(['slug' => $slug])->one() ?? throw new NotFoundHttpException('Карточка недоступна.');
        $saved = !Yii::$app->user->isGuest && Favorite::find()->where(['user_id' => Yii::$app->user->id, 'attraction_id' => $model->id])->exists();
        return $this->render('view', compact('model', 'saved'));
    }

    private function directory(string $table, string $field, string $title)
    {
        // Один запрос на весь справочник, включая категории без опубликованных объектов.
        $totals = (new \yii\db\Query())
            ->from('attraction')
            ->select([$field, 'total' => 'COUNT(*)', 'first_id' => 'MIN(id)'])
            ->where(['status' => 'published'])
            ->groupBy($field);
        $entries = (new \yii\db\Query())
            ->from(['d' => $table])
            ->select(['d.id', 'd.name', 'p.preview_path', 't.total'])
            ->leftJoin(['t' => $totals], "t.$field = d.id")
            ->leftJoin(['p' => 'attraction'], 'p.id = t.first_id')
            ->orderBy('d.name')
            ->all();
        return $this->render('directory', compact('entries', 'field', 'title'));
    }

    public function actionRegions()
    {
        return $this->directory(Region::tableName(), 'region_id', 'Местности');
    }

    public function actionCategories()
    {
        return $this->directory(Category::tableName(), 'category_id', 'Категории');
    }

    public function actionMap()
    {
        return $this->render('map', ['items' => Attraction::catalog(Yii::$app->request->get())->all()]);
    }

    public function actionCredits()
    {
        return $this->render('credits');
    }

    public function actionLogin()
    {
        return $this->auth(false);
    }

    public function actionSignup()
    {
        return $this->auth(true);
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    private function auth($signup)
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }
        $error = '';
        $email = '';
        if (Yii::$app->request->isPost) {
            $input = Yii::$app->request->post();
            $email = strtolower(trim(is_string($input['email'] ?? null) ? $input['email'] : ''));
            $password = $input['password'] ?? '';
            if (!is_string($password) || strlen($password) > 72 || str_contains($password, chr(0))) {
                $password = '';
            }
            if (!mb_check_encoding($email, 'UTF-8') || str_contains($email, chr(0)) || strlen($email) > 254) {
                $email = '';
            }
            if ($signup) {
                $user = new AppUser();
                $user->email = $email;
                $user->role = 'user';
                $user->is_active = true;
                try {
                    $user->setPassword($password);
                    if (!$user->save()) {
                        $error = implode(' ', $user->firstErrors);
                    }
                } catch (\DomainException $e) {
                    $error = $e->getMessage();
                } catch (\yii\db\IntegrityException $e) {
                    $error = 'Адрес уже занят.';
                }
            } else {
                $user = AppUser::findOne(['email' => $email, 'is_active' => true]);
                if (!$user || !Yii::$app->security->validatePassword($password, $user->password_hash)) {
                    $error = 'Неверная почта или пароль.';
                }
            }
            if ($error === '' && Yii::$app->user->login($user)) {
                return $this->redirect($user->isAdmin ? '/admin' : '/profile');
            }
        }
        return $this->render('auth', compact('email', 'error', 'signup'));
    }

    public function actionError()
    {
        $e = Yii::$app->errorHandler->exception;
        $status = $e instanceof \yii\web\HttpException ? $e->statusCode : 500;
        Yii::$app->response->statusCode = $status;
        $message = $status === 500 ? 'Ошибка при обработке запроса.' : ($e->getMessage() ?: 'Страница недоступна.');
        if (str_starts_with(Yii::$app->request->pathInfo, 'api/')) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['status' => $status, 'message' => $message];
        }
        return $this->render('error', compact('status', 'message'));
    }
}
