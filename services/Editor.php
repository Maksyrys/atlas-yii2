<?php

namespace app\services;

use Yii;
use app\models\AppUser;
use app\models\Attraction;
use app\models\AttractionPhoto;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\db\IntegrityException;
use yii\web\UploadedFile;

final class Editor
{
    private Images $images;

    public function __construct()
    {
        $this->images = new Images();
    }

    public static function fields(ActiveRecord $model): array
    {
        return match ($model::tableName()) {
            'app_user' => ['email', 'role', 'is_active'],
            'attraction' => ['name', 'region_id', 'category_id', 'latitude', 'longitude', 'description', 'slug', 'status'],
            'attraction_photo' => ['attraction_id', 'alt_text', 'sort_order'],
            'favorite' => ['user_id', 'attraction_id'],
            'region', 'category' => ['name', 'slug'],
        };
    }

    private function fill(ActiveRecord $model, bool $suggest): void
    {
        $values = Yii::$app->request->post();
        $fields = self::fields($model);
        if ($suggest) {
            $fields = array_diff($fields, ['status', 'slug']);
        }

        foreach ($fields as $key) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            if (!is_string($values[$key]) || str_contains($values[$key], "\0") || !mb_check_encoding($values[$key], 'UTF-8')) {
                throw new \DomainException('Проверьте поле «' . $model->getAttributeLabel($key) . '».');
            }
            $value = trim($values[$key]);
            if (str_ends_with($key, '_id') && !Attraction::validId($value)) {
                throw new \DomainException('Выберите существующую запись в поле «' . $model->getAttributeLabel($key) . '».');
            }
            $model->$key = in_array($key, ['latitude', 'longitude'], true) ? str_replace(',', '.', $value) : $value;
        }

        if ($model instanceof AppUser) {
            $password = $values['password'] ?? '';
            if ($model->isNewRecord || $password !== '') {
                $model->setPassword($password);
            }
            if (!$model->isNewRecord && (int) $model->id === (int) Yii::$app->user->id && !$model->isAdmin) {
                throw new \DomainException('Нельзя заблокировать себя или снять с себя роль администратора.');
            }
        }

        if ($model instanceof Attraction) {
            if ($model->isNewRecord) {
                $model->author_id = Yii::$app->user->id;
            }
            if ($suggest) {
                if ($model->getOldAttribute('status') === 'published' || (int) $model->author_id !== (int) Yii::$app->user->id) {
                    throw new \DomainException('Редактирование недоступно.');
                }
                $model->status = 'pending';
                if ($model->isNewRecord) {
                    $model->slug = 'place-' . bin2hex(random_bytes(6));
                }
            }
            $model->updated_at = new Expression('clock_timestamp()');
        }
    }

    private function cover(Attraction|AttractionPhoto $model): void
    {
        $key = $model instanceof Attraction ? 'preview_path' : 'file_path';
        $file = UploadedFile::getInstanceByName('image');
        if ($file) {
            $this->images->retire($model->$key);
            $model->$key = $this->images->store($file);
        } elseif ($model->isNewRecord) {
            throw new \DomainException('Выберите изображение JPG, PNG или WebP до 5 МБ.');
        }
    }

    private function saveRow(ActiveRecord $row): void
    {
        if (!$row->save()) {
            throw new \DomainException(implode(' ', $row->firstErrors));
        }
    }

    private function checkGallery(int $id): void
    {
        if (Attraction::find()->where(['id' => $id, 'status' => 'published'])->exists()
            && !AttractionPhoto::find()->where(['attraction_id' => $id])->exists()) {
            throw new \DomainException('У опубликованного объекта должна остаться хотя бы одна дополнительная фотография.');
        }
    }

    private function saveAttraction(Attraction $model): void
    {
        $files = UploadedFile::getInstancesByName('gallery');
        if (count($files) > 10) {
            throw new \DomainException('За один раз можно добавить не более 10 фотографий.');
        }
        if ($model->isNewRecord && !$files) {
            throw new \DomainException('Добавьте хотя бы одну дополнительную фотографию.');
        }
        $this->cover($model);
        $this->saveRow($model);
        if ($files) {
            $order = (int) $model->getPhotos()->max('sort_order');
            foreach ($files as $file) {
                $photo = new AttractionPhoto();
                $photo->attraction_id = $model->id;
                $photo->sort_order = ++$order;
                $photo->alt_text = $model->name . ' — фото ' . $order;
                $photo->file_path = $this->images->store($file);
                $this->saveRow($photo);
            }
        }
        $this->checkGallery($model->id);
    }

    /** Порядок блокировки одинаков при переносе снимка в любую сторону. */
    private function lockParents(AttractionPhoto $photo): array
    {
        $parents = array_unique(array_filter([$photo->getOldAttribute('attraction_id'), $photo->attraction_id]));
        sort($parents, SORT_NUMERIC);
        foreach ($parents as $id) {
            $exists = Yii::$app->db->createCommand(
                'SELECT id FROM attraction WHERE id = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar();
            if (!$exists) {
                throw new \DomainException('Объект не найден.');
            }
        }
        return $parents;
    }

    private function remove(ActiveRecord $record): void
    {
        if ($record instanceof AppUser && (int) $record->id === (int) Yii::$app->user->id) {
            throw new \DomainException('Нельзя удалить собственную учётную запись.');
        }
        if ($record instanceof Attraction) {
            $this->images->retire($record->preview_path);
            foreach ($record->photos as $photo) {
                $this->images->retire($photo->file_path);
            }
        }
        if ($record instanceof AttractionPhoto) {
            $this->images->retire($record->file_path);
        }
        if ($record->delete() !== 1) {
            throw new \DomainException('Запись уже удалена.');
        }
    }

    public function save(ActiveRecord $model, bool $suggest = false, bool $delete = false): bool
    {
        $original = $model->isNewRecord ? null : $model->getOldAttributes();
        $committed = false;
        $tx = Yii::$app->db->beginTransaction();
        try {
            if (!$delete) {
                $this->fill($model, $suggest);
            }
            $parents = $model instanceof AttractionPhoto ? $this->lockParents($model) : [];
            if (!$model->isNewRecord) {
                Revision::check($model);
            }

            if ($delete) {
                $this->remove($model);
            } elseif ($model instanceof Attraction) {
                $this->saveAttraction($model);
            } else {
                if ($model instanceof AttractionPhoto) {
                    $this->cover($model);
                }
                $this->saveRow($model);
            }

            foreach ($parents as $id) {
                $this->checkGallery($id);
                Attraction::updateAll(['updated_at' => new Expression('clock_timestamp()')], ['id' => $id]);
            }
            $tx->commit();
            $committed = true;
        } catch (\DomainException | IntegrityException $e) {
            $message = $e instanceof IntegrityException
                ? 'Запись уже существует или используется в другом разделе.'
                : $e->getMessage();
            if (!$model->hasErrors()) {
                $model->addError('form', $message);
            }
        } finally {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            $this->images->finish($committed);
            if (!$committed) {
                $model->setOldAttributes($original);
                foreach (['id', 'preview_path', 'file_path', 'updated_at', 'password_hash'] as $field) {
                    if ($model->hasAttribute($field)) {
                        $model->$field = $original[$field] ?? null;
                    }
                }
            }
        }
        return $committed;
    }
}
