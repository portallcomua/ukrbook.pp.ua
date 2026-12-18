<?php
namespace humhub\modules\uadislike\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Дизлайк до будь-якого контенту (polymorphic).
 * @property string $object_model
 * @property int $object_id
 * @property int $created_by
 */
class Dislike extends ActiveRecord
{
    public static function tableName() { return 'uadislike'; }

    public function rules()
    {
        return [
            [['object_model', 'object_id'], 'required'],
            [['object_id', 'created_by'], 'integer'],
            [['object_model', 'created_at'], 'string', 'max' => 255],
        ];
    }

    public static function countFor(string $model, int $id): int
    {
        return (int)self::find()->where(['object_model' => $model, 'object_id' => $id])->count();
    }

    public static function isDislikedByCurrentUser(string $model, int $id): bool
    {
        if (Yii::$app->user->isGuest) return false;
        return self::find()->where([
            'object_model' => $model, 'object_id' => $id, 'created_by' => Yii::$app->user->id,
        ])->exists();
    }
}
