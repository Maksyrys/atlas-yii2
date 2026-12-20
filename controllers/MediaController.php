<?php

namespace app\controllers;

use app\models\Attraction;
use app\models\AttractionPhoto;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class MediaController extends Controller
{
    /** Файлы заявок до публикации видны только автору и администратору. */
    public function actionImage(string $filename): Response
    {
        if (!preg_match('~^[0-9a-f]{32}\.(?:jpe?g|png|webp)$~D', $filename)) {
            throw new NotFoundHttpException();
        }
        $url = '/uploads/' . $filename;
        $parents = AttractionPhoto::find()->select('attraction_id')->where(['file_path' => $url]);
        $objects = Attraction::find()->where(['or', ['preview_path' => $url], ['id' => $parents]]);
        $viewer = Yii::$app->user->identity;
        if (!$viewer?->isAdmin) {
            $access = ['or', ['status' => 'published']];
            if ($viewer) {
                $access[] = ['author_id' => $viewer->id];
            }
            $objects->andWhere($access);
        }
        $path = Yii::getAlias('@webroot') . $url;
        if (!$objects->exists() || !is_file($path)) {
            throw new NotFoundHttpException('Фото недоступно.');
        }
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return Yii::$app->response->sendFile($path, $filename, ['inline' => true]);
    }
}
