<?php
namespace humhub\modules\uabonus\models;

use Yii;
use humhub\modules\user\models\User;
use yii\db\ActiveRecord;

/**
 * Факт обміну бонусів на винагороду.
 * @property string|null $code       виданий промокод
 * @property string $status          issued|used|cancelled
 */
class BonusRedemption extends ActiveRecord
{
    public static function tableName() { return 'uabonus_redemption'; }

    public function rules()
    {
        return [
            [['user_id', 'reward_id', 'cost'], 'required'],
            [['user_id', 'reward_id'], 'integer'],
            [['cost'], 'number'],
            [['code', 'status', 'created_at'], 'string', 'max' => 255],
        ];
    }

    public function getReward() { return $this->hasOne(BonusReward::class, ['id' => 'reward_id']); }
    public function getUser() { return $this->hasOne(User::class, ['id' => 'user_id']); }

    public function getStatusLabel(): string
    {
        return [
            'issued' => Yii::t('UabonusModule.base', 'Видано'),
            'used' => Yii::t('UabonusModule.base', 'Використано'),
            'cancelled' => Yii::t('UabonusModule.base', 'Скасовано'),
        ][$this->status] ?? $this->status;
    }
}
