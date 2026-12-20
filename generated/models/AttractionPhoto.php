<?php

namespace app\generated\models;

use Yii;

/**
 * This is the model class for table "attraction_photo".
 *
 * @property int $id
 * @property int $attraction_id
 * @property string $file_path
 * @property string $alt_text
 * @property int $sort_order
 *
 * @property Attraction $attraction
 */
class AttractionPhoto extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'attraction_photo';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['sort_order'], 'default', 'value' => 0],
            [['attraction_id', 'file_path', 'alt_text'], 'required'],
            [['attraction_id', 'sort_order'], 'default', 'value' => null],
            [['attraction_id', 'sort_order'], 'integer'],
            [['file_path'], 'string', 'max' => 255],
            [['alt_text'], 'string', 'max' => 180],
            [['attraction_id'], 'exist', 'skipOnError' => true, 'targetClass' => Attraction::class, 'targetAttribute' => ['attraction_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'attraction_id' => 'Attraction ID',
            'file_path' => 'File Path',
            'alt_text' => 'Alt Text',
            'sort_order' => 'Sort Order',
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

}
