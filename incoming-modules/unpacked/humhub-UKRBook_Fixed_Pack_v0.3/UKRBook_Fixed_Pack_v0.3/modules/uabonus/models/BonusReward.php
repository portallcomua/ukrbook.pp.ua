<?php
namespace humhub\modules\uabonus\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Винагорода в магазині бонусів.
 * type = internal (внутрішня плюшка) | promo (промокод партнера)
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property float $cost
 * @property string $type
 * @property int|null $partner_id
 * @property int|null $stock  null = необмежено
 * @property int $status
 */
class BonusReward extends ActiveRecord
{
    public const TYPE_INTERNAL = 'internal';
    public const TYPE_PROMO = 'promo';

    public static function tableName() { return 'uabonus_reward'; }

    public function rules()
    {
        return [
            [['title', 'cost', 'type'], 'required'],
            [['title', 'image_url'], 'string', 'max' => 255],
            [['description', 'promo_codes'], 'string'],
            [['cost'], 'number', 'min' => 0],
            [['partner_id', 'stock', 'status'], 'integer'],
            [['type'], 'in', 'range' => [self::TYPE_INTERNAL, self::TYPE_PROMO]],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => Yii::t('UabonusModule.base', 'Назва винагороди'),
            'description' => Yii::t('UabonusModule.base', 'Опис'),
            'cost' => Yii::t('UabonusModule.base', 'Ціна в бонусах'),
            'type' => Yii::t('UabonusModule.base', 'Тип'),
            'partner_id' => Yii::t('UabonusModule.base', 'Партнер'),
            'stock' => Yii::t('UabonusModule.base', 'Залишок (порожньо = без обмежень)'),
            'promo_codes' => Yii::t('UabonusModule.base', 'Промокоди (по одному в рядку)'),
            'image_url' => Yii::t('UabonusModule.base', 'Зображення (URL)'),
            'status' => Yii::t('UabonusModule.base', 'Активна'),
        ];
    }

    public function getPartner() { return $this->hasOne(BonusPartner::class, ['id' => 'partner_id']); }

    public function getTypeLabel(): string
    {
        return $this->type === self::TYPE_PROMO
            ? Yii::t('UabonusModule.base', 'Промокод партнера')
            : Yii::t('UabonusModule.base', 'Внутрішня винагорода');
    }

    /** Дістає наступний вільний промокод і видаляє його з пулу. */
    public function popPromoCode(): ?string
    {
        if ($this->type !== self::TYPE_PROMO) return null;
        $codes = array_values(array_filter(array_map('trim', explode("\n", (string)$this->promo_codes))));
        if (!$codes) return null;
        $code = array_shift($codes);
        $this->promo_codes = implode("\n", $codes);
        $this->save(false, ['promo_codes']);
        return $code;
    }

    public function isAvailable(): bool
    {
        if (!$this->status) return false;
        if ($this->stock !== null && $this->stock <= 0) return false;
        if ($this->type === self::TYPE_PROMO && trim((string)$this->promo_codes) === '') return false;
        return true;
    }
}
