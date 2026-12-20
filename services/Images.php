<?php

namespace app\services;

use Yii;
use yii\validators\ImageValidator;
use yii\web\UploadedFile;

/** Старый файл можно удалить только после успешной фиксации записи в PostgreSQL. */
final class Images
{
    private array $created = [];
    private array $retired = [];

    public function store(UploadedFile $upload): string
    {
        $validator = new ImageValidator([
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
            'maxSize' => 5 * 1024 * 1024,
            'maxWidth' => 10000,
            'maxHeight' => 10000,
            'skipOnEmpty' => false,
        ]);

        if (!$validator->validate($upload, $error)) {
            throw new \DomainException($error);
        }

        $url = '/uploads/' . bin2hex(random_bytes(16)) . '.' . strtolower($upload->extension);
        $this->created[] = $url;
        if (!$upload->saveAs(Yii::getAlias('@webroot') . $url)) {
            throw new \DomainException('Не удалось сохранить файл.');
        }
        return $url;
    }

    public function retire(?string $url): void
    {
        if ($url && preg_match('~^/uploads/[a-f0-9]{32}\.(jpe?g|png|webp)$~D', $url)) {
            $this->retired[] = $url;
        }
    }

    public function finish(bool $committed): void
    {
        foreach ($committed ? $this->retired : $this->created as $url) {
            $path = Yii::getAlias('@webroot') . $url;
            if (is_file($path) && !@unlink($path)) {
                Yii::warning('Не удалось удалить файл ' . $url, __METHOD__);
            }
        }
        $this->created = $this->retired = [];
    }
}
