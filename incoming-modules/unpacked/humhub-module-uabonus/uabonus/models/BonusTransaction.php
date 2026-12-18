<?php
namespace humhub\modules\uabonus\models;

use Yii;
use humhub\modules\user\models\User;
use yii\db\ActiveRecord;

/**
 * Історія руху бонусів.
 * @property int $id
 * @property int $user_id
 * @property float $amount            + нарахування / - списання
 * @property float $balance_after
 * @property string $source           post|comment|like_received|redeem|admin
 * @property float|null $ua_ratio     відсоток української в тексті
 */
class BonusTransaction extends ActiveRecord
{
    public static function tableName() { return 'uabonus_transaction'; }

    public function rules()
    {
        return [
            [['user_id', 'amount', 'source'], 'required'],
            [['user_id', 'object_id'], 'integer'],
            [['amount', 'balance_after', 'ua_ratio'], 'number'],
            [['source', 'object_model', 'note', 'created_at'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return [
            'amount' => Yii::t('UabonusModule.base', 'Сума'),
            'balance_after' => Yii::t('UabonusModule.base', 'Баланс після'),
            'source' => Yii::t('UabonusModule.base', 'Джерело'),
            'ua_ratio' => Yii::t('UabonusModule.base', 'Українська, %'),
            'created_at' => Yii::t('UabonusModule.base', 'Дата'),
        ];
    }

    public function getSourceLabel(): string
    {
        return [
            'post' => Yii::t('UabonusModule.base', 'Допис українською'),
            'comment' => Yii::t('UabonusModule.base', 'Коментар українською'),
            'like_received' => Yii::t('UabonusModule.base', 'Отриманий лайк'),
            'redeem' => Yii::t('UabonusModule.base', 'Обмін на винагороду'),
            'admin' => Yii::t('UabonusModule.base', 'Коригування адміністратором'),
        ][$this->source] ?? $this->source;
    }

    public function getUser() { return $this->hasOne(User::class, ['id' => 'user_id']); }
}
