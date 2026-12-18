<?php
namespace humhub\modules\uabonus\models;

use Yii;
use yii\base\Model;

/** Форма налаштувань модуля в адмінці. */
class ConfigureForm extends Model
{
    public $pointsPerPost;
    public $pointsPerComment;
    public $pointsPerLikeReceived;
    public $minUaRatio;
    public $proportional;
    public $minChars;
    public $dailyLimit;
    public $monthlyLimit;
    public $currencyName;
    public $pointsPerUah;

    public function rules()
    {
        return [
            [['pointsPerPost', 'pointsPerComment', 'pointsPerLikeReceived', 'dailyLimit', 'monthlyLimit', 'pointsPerUah'], 'number', 'min' => 0],
            [['minUaRatio'], 'number', 'min' => 0, 'max' => 100],
            [['minChars'], 'integer', 'min' => 0],
            [['proportional'], 'boolean'],
            [['currencyName'], 'string', 'max' => 50],
        ];
    }

    public function attributeLabels()
    {
        return [
            'pointsPerPost' => Yii::t('UabonusModule.base', 'Балів за допис українською'),
            'pointsPerComment' => Yii::t('UabonusModule.base', 'Балів за коментар українською'),
            'pointsPerLikeReceived' => Yii::t('UabonusModule.base', 'Балів автору за отриманий лайк'),
            'minUaRatio' => Yii::t('UabonusModule.base', 'Мінімальний відсоток української мови (%)'),
            'proportional' => Yii::t('UabonusModule.base', 'Нараховувати пропорційно відсотку української'),
            'minChars' => Yii::t('UabonusModule.base', 'Мінімальна довжина тексту (символів)'),
            'dailyLimit' => Yii::t('UabonusModule.base', 'Денний ліміт нарахування (0 = без ліміту)'),
            'monthlyLimit' => Yii::t('UabonusModule.base', 'Місячний ліміт нарахування (0 = без ліміту)'),
            'currencyName' => Yii::t('UabonusModule.base', 'Назва валюти бонусів'),
            'pointsPerUah' => Yii::t('UabonusModule.base', 'Скільки балів дорівнює 1 грн знижки'),
        ];
    }

    public function loadSettings(): self
    {
        foreach (Yii::$app->getModule('uabonus')->getSettingsArray() as $key => $value) {
            if (property_exists($this, $key)) $this->$key = $value;
        }
        return $this;
    }

    public function saveSettings(): bool
    {
        if (!$this->validate()) return false;
        $s = Yii::$app->getModule('uabonus')->settings;
        foreach ($this->attributes as $key => $value) {
            $s->set($key, is_bool($value) ? (int)$value : $value);
        }
        return true;
    }
}
