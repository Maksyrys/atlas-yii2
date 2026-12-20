<?php

namespace app\services;

use Yii;
use app\models\{Attraction,AttractionPhoto,AppUser};
use yii\web\UploadedFile;
use yii\validators\ImageValidator;
use yii\db\IntegrityException;

/** Белый список полей, загрузка изображений и проверка целостности галереи. */
class Editor
{
    private array $added = [];
    private array $obsolete = [];

    public static function fields($model): array
    {
        return match($model::tableName()) {
            'app_user' => ['email','role','is_active'],
            'attraction' => ['name','region_id','category_id','latitude','longitude','description','slug','status'],
            'attraction_photo' => ['attraction_id','alt_text','sort_order'],
            'favorite' => ['user_id','attraction_id'],
            default => ['name','slug'],
        };
    }

    private function image(UploadedFile $upload): string
    {
        $validator = new ImageValidator([
            'extensions' => ['jpg','jpeg','png','webp'],'mimeTypes' => ['image/jpeg','image/png','image/webp'],
            'maxSize' => 5242880,'maxWidth' => 10000,'maxHeight' => 10000,'skipOnEmpty' => false,
        ]);
        if (!$validator->validate($upload, $error)) {
            throw new \DomainException($error);
        }
        $url = '/uploads/'.bin2hex(random_bytes(16)).'.'.strtolower($upload->extension);
        $path = Yii::getAlias('@webroot').$url;
        if (!$upload->saveAs($path)) {
            throw new \DomainException('Не удалось сохранить файл.');
        }
        $this->added[] = $url;
        return $url;
    }

    private function clean(array $paths)
    {
        foreach ($paths as $url) {
            if (!is_string($url) || !preg_match('~^/uploads/[a-f0-9]{32}\.(jpe?g|png|webp)$~D', $url)) {
                continue;
            }
            $file = Yii::getAlias('@webroot').$url;
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function lock($model)
    {
        // Один и тот же родитель блокируется при публикации и изменении его фотографий.
        $ids = match(true) {
            $model instanceof Attraction => [$model->id],
            $model instanceof AttractionPhoto => [$model->getOldAttribute('attraction_id'),$model->attraction_id],
            default => [],
        };
        $ids = array_unique(array_filter($ids));
        sort($ids);
        foreach ($ids as $id) {
            Yii::$app->db->createCommand('SELECT id FROM attraction WHERE id=:id FOR UPDATE', [':id' => $id])->queryScalar();
        }
        if ($model instanceof Attraction && !$model->isNewRecord) {
            $current = Attraction::findOne($model->id);
            if (!$current || $current->updated_at !== $model->getOldAttribute('updated_at')) {
                throw new \DomainException('Запись изменилась. Откройте её заново.');
            }
        }
        if ($model instanceof AppUser && !$model->isNewRecord && (int)$model->id === (int)Yii::$app->user->id
            && (!$model->is_active || $model->role !== 'admin')) {
            throw new \DomainException('Нельзя отключить свою учётную запись или снять с себя роль администратора.');
        }
    }

    private function gallery($id)
    {
        if ($id && Attraction::find()->where(['id' => $id,'status' => 'published'])->exists()
            && !AttractionPhoto::find()->where(['attraction_id' => $id])->exists()) {
            throw new \DomainException('У опубликованного объекта должна остаться хотя бы одна дополнительная фотография.');
        }
    }

    public function save($model, bool $suggest = false, bool $delete = false): bool
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $new = $model->isNewRecord;
            $oldParent = $model instanceof AttractionPhoto ? $model->getOldAttribute('attraction_id') : null;
            if (!$delete) {
                $values = Yii::$app->request->post();
                foreach (self::fields($model) as $key) {
                    if ($suggest && in_array($key, ['status','slug'], true)) {
                        continue;
                    }
                    if (isset($values[$key]) && is_string($values[$key])) {
                        $model->$key = trim($values[$key]);
                    }
                }
            }
            $this->lock($model);
            if ($delete) {
                if ($model instanceof AppUser && (int)$model->id === (int)Yii::$app->user->id) {
                    throw new \DomainException('Нельзя удалить собственную учётную запись.');
                }
                if ($model instanceof Attraction) {
                    $this->obsolete[] = $model->preview_path;
                    foreach ($model->photos as $p) {
                        $this->obsolete[] = $p->file_path;
                    }
                }
                if ($model instanceof AttractionPhoto) {
                    $this->obsolete[] = $model->file_path;
                }
                $model->delete();
            } else {
                if ($model instanceof AppUser) {
                    $pw = Yii::$app->request->post('password', '');
                    if ($new || $pw !== '') {
                        $model->setPassword($pw);
                    }
                }
                if ($model instanceof Attraction || $model instanceof AttractionPhoto) {
                    $key = $model instanceof Attraction ? 'preview_path' : 'file_path';
                    $cover = UploadedFile::getInstanceByName('image');
                    if ($cover) {
                        $this->obsolete[] = $model->$key;
                        $model->$key = $this->image($cover);
                    } elseif ($new) {
                        throw new \DomainException('Выберите изображение JPG, PNG или WebP до 5 МБ.');
                    }
                }
                if ($model instanceof Attraction) {
                    if ($new) {
                        $model->author_id = Yii::$app->user->id;
                    }
                    if ($suggest) {
                        if (!$new && ($model->getOldAttribute('status') === 'published' || (int)$model->author_id !== (int)Yii::$app->user->id)) {
                            throw new \DomainException('Редактирование недоступно.');
                        }
                        $model->status = 'pending';
                        if ($new) {
                            $model->slug = 'place-'.bin2hex(random_bytes(6));
                        }
                    }
                    $model->updated_at = new \yii\db\Expression('clock_timestamp()');
                }
                if (!$model->save()) {
                    throw new \DomainException('');
                }
                if ($model instanceof Attraction) {
                    $files = UploadedFile::getInstancesByName('gallery');
                    if (count($files) > 10) {
                        throw new \DomainException('Выберите до десяти дополнительных фотографий.');
                    }
                    if ($new && !$files) {
                        throw new \DomainException('Загрузите хотя бы одну дополнительную фотографию.');
                    }
                    $order = (int)$model->getPhotos()->max('sort_order');
                    foreach ($files as $item) {
                        $p = new AttractionPhoto();
                        $p->file_path = $this->image($item);
                        $p->sort_order = ++$order;
                        $p->alt_text = $model->name.' — фото '.$order;
                        $p->attraction_id = $model->id;
                        if (!$p->save()) {
                            throw new \DomainException(implode(' ', $p->firstErrors));
                        }
                    }
                    $this->gallery($model->id);
                }
            }
            $this->gallery($oldParent);
            $tx->commit();
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            $this->clean($this->added);
            if ($e instanceof \DomainException) {
                $msg = $e->getMessage();
            } elseif ($e instanceof IntegrityException) {
                $msg = 'Запись уже существует или на неё ссылаются другие записи.';
            } else {
                throw $e;
            }
            if ($msg !== '') {
                $model->addError('form', $msg);
            }
            if (isset($new) && $new && !$model->isNewRecord) {
                $model->setIsNewRecord(true);
                if ($model->hasAttribute('id')) {
                    $model->id = null;
                }
            }
            if (isset($key) && isset($cover) && $cover) {
                $model->$key = $this->obsolete[0] ?? null;
            }
            return false;
        }
        $this->clean($this->obsolete);
        return true;
    }
}
