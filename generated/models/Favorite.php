<?php

namespace app\generated\models;

use Yii;

/**
 * This is the model class for table "favorite".
 *
 * @property int $user_id
 * @property int $attraction_id
 * @property string $created_at
 *
 * @property Attraction $attraction
 * @property AppUser $user
 */
class Favorite extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'favorite';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'attraction_id'], 'required'],
            [['user_id', 'attraction_id'], 'default', 'value' => null],
            [['user_id', 'attraction_id'], 'integer'],
            [['created_at'], 'safe'],
            [['user_id', 'attraction_id'], 'unique', 'targetAttribute' => ['user_id', 'attraction_id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => AppUser::class, 'targetAttribute' => ['user_id' => 'id']],
            [['attraction_id'], 'exist', 'skipOnError' => true, 'targetClass' => Attraction::class, 'targetAttribute' => ['attraction_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'user_id' => 'User ID',
            'attraction_id' => 'Attraction ID',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[Attraction]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAttraction()
    {
        return $this->hasOne(Attraction::class, ['id' => 'attraction_id']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(AppUser::class, ['id' => 'user_id']);
    }

}
