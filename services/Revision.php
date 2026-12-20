<?php

namespace app\services;

use Yii;
use yii\db\ActiveRecord;
use yii\web\ConflictHttpException;

/** Версия строится из значений записи, которые пользователь видел при открытии формы. */
final class Revision
{
    public static function token(ActiveRecord $record): string
    {
        $attributes = $record->getOldAttributes();
        ksort($attributes);

        return hash_hmac(
            'sha256',
            $record::tableName() . json_encode($attributes, JSON_THROW_ON_ERROR),
            Yii::$app->request->cookieValidationKey
        );
    }

    public static function check(ActiveRecord $record): void
    {
        $db = Yii::$app->db;
        $query = $record::find()->where($record->getOldPrimaryKey(true));
        $command = $query->createCommand();
        $row = $db->createCommand($command->sql . ' FOR UPDATE', $command->params)->queryOne();
        $token = Yii::$app->request->post('revision');

        if (!$row || !is_string($token) || !hash_equals(self::token($record), $token)) {
            throw new ConflictHttpException('Запись уже изменена. Откройте актуальную версию и повторите правку.');
        }

        $current = new ($record::class)();
        $record::populateRecord($current, $row);
        if (!hash_equals(self::token($current), $token)) {
            throw new ConflictHttpException('Данные изменились во время сохранения. Откройте запись заново.');
        }
    }
}
