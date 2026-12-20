<?php

namespace app\models;

use Yii;

class AppUser extends \app\generated\models\AppUser implements \yii\web\IdentityInterface
{
    // Gii считает выражение индекса lower(email) именем атрибута.
    public function rules()
    {
        return [
            ['email', 'trim'], ['email', 'filter', 'filter' => 'strtolower'],
            [['email', 'password_hash', 'role'], 'required'], ['email', 'string', 'max' => 254],
            ['email', 'email'], ['email', 'unique'], ['role', 'in', 'range' => ['admin', 'user']],
            ['is_active', 'required'], ['is_active', 'boolean'],
        ];
    }

    public function fields()
    {
        return ['id', 'email', 'role', 'is_active'];
    }

    public function attributeLabels()
    {
        return ['email' => 'Электронная почта', 'is_active' => 'Доступ', 'role' => 'Роль', 'password_hash' => 'Пароль'];
    }

    public function setPassword($password)
    {
        if (!is_string($password) || str_contains($password, chr(0)) || mb_strlen($password) < 10 || strlen($password) > 72) {
            throw new \DomainException('Длина пароля — от 10 символов до 72 байт.');
        }
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'is_active' => true]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return hash('sha256', $this->password_hash);
    }

    public function validateAuthKey($authKey)
    {
        return hash_equals($this->getAuthKey(), (string)$authKey);
    }

    public function getIsAdmin()
    {
        return $this->role === 'admin' && $this->is_active;
    }
}
