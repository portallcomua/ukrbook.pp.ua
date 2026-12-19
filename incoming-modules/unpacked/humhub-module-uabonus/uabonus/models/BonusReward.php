<?php
namespace humhub\modules\uabonus\models;
use Yii;
use yii\db\ActiveRecord;
class BonusReward extends ActiveRecord
{
    public const TYPE_INTERNAL = 'internal';
    public const TYPE_PROMO = 'promo';
    public static function tableName() { return 'uabonus_reward'; }
    public function rules()
    {
        return [
            [['title','cost','type'],'required'],
            [['title','image_url'],'string','max'=>255],
            [['description','promo_codes'],'string'],
            [['cost'],'number','min'=>0.01],
            [['partner_id','stock','status'],'integer'],
            [['stock'],'integer','min'=>0],
            [['status'],'in','range'=>[0,1]],
            [['type'],'in','range'=>[self::TYPE_INTERNAL,self::TYPE_PROMO]],
            [['type'],'validateActiveRewardType'],
            [['image_url'],'url','defaultScheme'=>'https','skipOnEmpty'=>true],
            [['partner_id'],'validatePromoPartner'],
            [['promo_codes'],'validatePromoCodes'],
        ];
    }
    public function validateActiveRewardType($attribute)
    {
        if ($this->status && $this->type === self::TYPE_INTERNAL) {
            $this->addError($attribute,Yii::t('UabonusModule.base','Внутрішні винагороди поки недоступні: їхній ефект ще не реалізовано. Використовуйте партнерські промокоди.'));
        }
    }
    public function validatePromoPartner($attribute)
    {
        if ($this->type !== self::TYPE_PROMO || !$this->status) return;
        if (!$this->partner_id || !BonusPartner::find()->where(['id'=>$this->partner_id,'status'=>1])->exists()) {
            $this->addError($attribute,Yii::t('UabonusModule.base','Для активного промокоду потрібен активний партнер.'));
        }
    }
    public function validatePromoCodes($attribute)
    {
        if ($this->type === self::TYPE_PROMO && $this->status && !$this->normalizedPromoCodes()) {
            $this->addError($attribute,Yii::t('UabonusModule.base','Додайте хоча б один промокод.'));
        }
    }
    public function normalizedPromoCodes(): array
    {
        $raw=str_replace(["\r\n","\r"],"\n",(string)$this->promo_codes);
        return array_values(array_unique(array_filter(array_map('trim',explode("\n",$raw)),static fn($v)=>$v!=='')));
    }
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) return false;
        if ($this->type===self::TYPE_PROMO) $this->promo_codes=implode("\n",$this->normalizedPromoCodes());
        else { $this->partner_id=null; $this->promo_codes=null; }
        return true;
    }
    public function attributeLabels()
    {
        return [
            'title'=>Yii::t('UabonusModule.base','Назва винагороди'),
            'description'=>Yii::t('UabonusModule.base','Опис'),
            'cost'=>Yii::t('UabonusModule.base','Ціна в бонусах'),
            'type'=>Yii::t('UabonusModule.base','Тип'),
            'partner_id'=>Yii::t('UabonusModule.base','Партнер'),
            'stock'=>Yii::t('UabonusModule.base','Залишок (порожньо = без обмежень)'),
            'promo_codes'=>Yii::t('UabonusModule.base','Промокоди (по одному в рядку)'),
            'image_url'=>Yii::t('UabonusModule.base','Зображення (URL)'),
            'status'=>Yii::t('UabonusModule.base','Активна'),
        ];
    }
    public function getPartner() { return $this->hasOne(BonusPartner::class,['id'=>'partner_id']); }
    public function getTypeLabel(): string
    {
        return $this->type===self::TYPE_PROMO ? Yii::t('UabonusModule.base','Промокод партнера') : Yii::t('UabonusModule.base','Внутрішня винагорода');
    }
    public function popPromoCode(): ?string
    {
        if ($this->type!==self::TYPE_PROMO) return null;
        $codes=$this->normalizedPromoCodes();
        if (!$codes) return null;
        $code=array_shift($codes);
        $this->promo_codes=implode("\n",$codes);
        if (!$this->save(false,['promo_codes'])) throw new \RuntimeException('Не вдалося зберегти використаний промокод.');
        return $code;
    }
    public function isAvailable(): bool
    {
        if (!$this->status || ($this->stock!==null && (int)$this->stock<=0)) return false;
        if ($this->type===self::TYPE_PROMO) return $this->partner!==null && (int)$this->partner->status===1 && count($this->normalizedPromoCodes())>0;
        // Не продаємо внутрішні переваги, доки їхній фактичний ефект не реалізований.
        return false;
    }
}
