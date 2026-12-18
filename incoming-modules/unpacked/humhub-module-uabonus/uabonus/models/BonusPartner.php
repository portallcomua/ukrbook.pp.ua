<?php
namespace humhub\modules\uabonus\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Партнер (магазин/фірма), з яким діє домовленість про знижки.
 * Керується в адмінці.
 * @property int $id
 * @property string $title
 * @property string|null $website
 * @property string|null $contact
 * @property string|null $description
 * @property int $status  1 = активний
 */
class BonusPartner extends ActiveRecord
{
    public static function tableName() { return 'uabonus_partner'; }

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title', 'website', 'contact'], 'string', 'max' => 255],
            [['description'], 'string'],
            [['status'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => Yii::t('UabonusModule.base', 'Назва магазину / фірми'),
            'website' => Yii::t('UabonusModule.base', 'Сайт'),
            'contact' => Yii::t('UabonusModule.base', 'Контакт для звірки'),
            'description' => Yii::t('UabonusModule.base', 'Умови співпраці'),
            'status' => Yii::t('UabonusModule.base', 'Активний'),
        ];
    }

    public function getRewards() { return $this->hasMany(BonusReward::class, ['partner_id' => 'id']); }
}
