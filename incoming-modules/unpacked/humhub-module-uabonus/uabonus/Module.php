<?php
namespace humhub\modules\uabonus;

use Yii;
use yii\helpers\Url;

/**
 * Модуль "Мовні бонуси".
 * Правила нарахування налаштовуються в адмінці; штучних денних і місячних
 * обмежень на заробіток користувачів немає.
 */
class Module extends \humhub\components\Module
{
    public $resourcesPath = 'resources';

    public function getConfigUrl()
    {
        return Url::to(['/uabonus/admin/index']);
    }

    public function getSettingsArray(): array
    {
        $s = $this->settings;
        return [
            'pointsPerPost'         => (float)$s->get('pointsPerPost', 5),
            'pointsPerComment'      => (float)$s->get('pointsPerComment', 1),
            'pointsPerLikeReceived' => (float)$s->get('pointsPerLikeReceived', 0.5),
            'minUaRatio'            => (float)$s->get('minUaRatio', 70),
            'proportional'          => (bool)$s->get('proportional', true),
            'minChars'              => (int)$s->get('minChars', 30),
            'currencyName'          => $s->get('currencyName', 'бонуси'),
            'pointsPerUah'          => (float)$s->get('pointsPerUah', 10),
        ];
    }

    public function getSetting(string $key)
    {
        return $this->getSettingsArray()[$key] ?? null;
    }

    public function disable()
    {
        foreach ([
            models\BonusTransaction::tableName(),
            models\BonusRedemption::tableName(),
            models\BonusReward::tableName(),
            models\BonusPartner::tableName(),
            models\BonusWallet::tableName(),
        ] as $table) {
            Yii::$app->db->createCommand()->delete($table)->execute();
        }
        parent::disable();
    }
}
