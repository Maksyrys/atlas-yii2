<?php

namespace app\generated\models;

use Yii;

/**
 * This is the model class for table "app_user".
 *
 * @property int $id
 * @property string $email
 * @property string $password_hash
 * @property string $role
 * @property bool $is_active
 * @property string $created_at
 *
 * @property Attraction[] $attractions
 * @property Attraction[] $attractions0
 * @property Favorite[] $favorites
 */
class AppUser extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'app_user';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['role'], 'default', 'value' => 'user'],
            [['is_active'], 'default', 'value' => 1],
            [['email', 'password_hash'], 'required'],
            [['is_active'], 'boolean'],
            [['created_at'], 'safe'],
            [['email'], 'string', 'max' => 254],
            [['password_hash'], 'string', 'max' => 255],
            [['role'], 'string', 'max' => 10],
            [['lower(email::text)'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'email' => 'Email',
            'password_hash' => 'Password Hash',
            'role' => 'Role',
            'is_active' => 'Is Active',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[Attractions]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAttractions()
    {
        return $this->hasMany(Attraction::class, ['author_id' => 'id']);
    }

    /**
     * Gets query for [[Attractions0]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAttractions0()
    {
        return $this->hasMany(Attraction::class, ['id' => 'attraction_id'])->viaTable('favorite', ['user_id' => 'id']);
    }

    /**
     * Gets query for [[Favorites]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFavorites()
    {
        return $this->hasMany(Favorite::class, ['user_id' => 'id']);
    }

}
