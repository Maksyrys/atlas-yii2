<?php

namespace app\commands;

use Yii;
use yii\gii\generators\model\Generator as ModelGenerator;
use yii\gii\generators\crud\Generator as CrudGenerator;
use yii\helpers\FileHelper;
use yii\helpers\Inflector;

class BuildController extends \yii\console\Controller
{
    /** Генерация воспроизводима. Ручная логика находится вне целевых каталогов. */
    public function actionGii()
    {
        $namespace = 'app\generated\models';
        FileHelper::createDirectory(Yii::getAlias('@app/generated/models'));
        $this->writeFiles(new ModelGenerator([
            'tableName' => '*', 'ns' => $namespace, 'useSchemaName' => false,
            'generateRelations' => ModelGenerator::RELATIONS_ALL,
        ]));
        foreach (['Attraction', 'Region', 'Category', 'AttractionPhoto', 'AppUser', 'Favorite'] as $name) {
            $this->writeFiles(new CrudGenerator([
                'modelClass' => $namespace . '\\' . $name,
                'controllerClass' => 'app\controllers\admin\\' . $name . 'Controller',
                'viewPath' => '@app/views/admin/' . Inflector::camel2id($name),
                'template' => 'atlas', 'templates' => ['atlas' => '@app/gii/crud'],
            ]));
        }
    }

    private function writeFiles($generator)
    {
        if (!$generator->validate()) {
            throw new \RuntimeException(json_encode($generator->errors, JSON_UNESCAPED_UNICODE));
        }
        foreach ($generator->generate() as $file) {
            if ($file->save() !== true) {
                throw new \RuntimeException('Ошибка записи ' . $file->path);
            }
            $this->stdout(str_replace(Yii::getAlias('@app') . '/', '', $file->path) . "\n");
        }
    }
}
