<?php

namespace app\generated\models;

use Yii;

/**
 * This is the model class for table "attraction".
 *
 * @property int $id
 * @property int $region_id
 * @property int $category_id
 * @property int|null $author_id
 * @property string $name
 * @property string $slug
 * @property float $latitude
 * @property float $longitude
 * @property string $description
 * @property string $preview_path
 * @property string $status
 * @property string $created_at
 * @property string $updated_at
 *
 * @property AttractionPhoto[] $attractionPhotos
 * @property AppUser $author
 * @property Category $category
 * @property Favorite[] $favorites
 * @property Region $region
 * @property AppUser[] $users
 */
class Attraction extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'attraction';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['author_id'], 'default', 'value' => null],
            [['status'], 'default', 'value' => 'pending'],
            [['region_id', 'category_id', 'name', 'slug', 'latitude', 'longitude', 'description', 'preview_path'], 'required'],
            [['region_id', 'category_id', 'author_id'], 'default', 'value' => null],
            [['region_id', 'category_id', 'author_id'], 'integer'],
            [['latitude', 'longitude'], 'number'],
            [['description'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['name'], 'string', 'max' => 160],
            [['slug'], 'string', 'max' => 180],
            [['preview_path'], 'string', 'max' => 255],
            [['status'], 'string', 'max' => 12],
            [['slug'], 'unique'],
            [['author_id'], 'exist', 'skipOnError' => true, 'targetClass' => AppUser::class, 'targetAttribute' => ['author_id' => 'id']],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id']],
            [['region_id'], 'exist', 'skipOnError' => true, 'targetClass' => Region::class, 'targetAttribute' => ['region_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'region_id' => 'Region ID',
            'category_id' => 'Category ID',
            'author_id' => 'Author ID',
            'name' => 'Name',
            'slug' => 'Slug',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'description' => 'Description',
            'preview_path' => 'Preview Path',
            'status' => 'Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[AttractionPhotos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAttractionPhotos()
    {
        return $this->hasMany(AttractionPhoto::class, ['attraction_id' => 'id']);
    }

    /**
     * Gets query for [[Author]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAuthor()
    {
        return $this->hasOne(AppUser::class, ['id' => 'author_id']);
    }

    /**
     * Gets query for [[Category]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    /**
     * Gets query for [[Favorites]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFavorites()
    {
        return $this->hasMany(Favorite::class, ['attraction_id' => 'id']);
    }

    /**
     * Gets query for [[Region]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRegion()
    {
        return $this->hasOne(Region::class, ['id' => 'region_id']);
    }

    /**
     * Gets query for [[Users]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(AppUser::class, ['id' => 'user_id'])->viaTable('favorite', ['attraction_id' => 'id']);
    }

}
