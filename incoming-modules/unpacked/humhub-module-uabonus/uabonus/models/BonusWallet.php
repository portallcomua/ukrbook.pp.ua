<?php
namespace humhub\modules\uabonus\models;

use humhub\modules\user\models\User;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property float $balance
 * @property float $lifetime_earned
 */
class BonusWallet extends ActiveRecord
{
    public static function tableName() { return 'uabonus_wallet'; }

    public function rules()
    {
        return [
            [['user_id'], 'required'],
            [['user_id'], 'integer'],
            [['balance', 'lifetime_earned'], 'number'],
        ];
    }

    public function getUser() { return $this->hasOne(User::class, ['id' => 'user_id']); }
}
