<?php
namespace humhub\modules\uabonus;

use Yii;
use yii\helpers\Url;

/**
 * Модуль "Мовні бонуси".
 * Усі правила нарахування налаштовуються в адмінці — у коді лише дефолти.
 */
class Module extends \humhub\components\Module
{
    public $resourcesPath = 'resources';

    /** @return string URL сторінки налаштувань в адмінці */
    public function getConfigUrl()
    {
        return Url::to(['/uabonus/admin/index']);
    }

    /** Значення за замовчуванням; реальні беруться з налаштувань модуля. */
    public function getSettingsArray(): array
    {
        $s = $this->settings;
        return [
            // Нарахування
            'pointsPerPost'        => (float)$s->get('pointsPerPost', 5),
            'pointsPerComment'     => (float)$s->get('pointsPerComment', 1),
            'pointsPerLikeReceived'=> (float)$s->get('pointsPerLikeReceived', 0.5),
            // Мовний поріг: мінімальний відсоток української, щоб нарахувати
            'minUaRatio'           => (float)$s->get('minUaRatio', 70),
            // Пропорційне нарахування: бали * (відсоток укр / 100)
            'proportional'         => (bool)$s->get('proportional', true),
            'minChars'             => (int)$s->get('minChars', 30),
            // Ліміти
            'dailyLimit'           => (float)$s->get('dailyLimit', 50),
            'monthlyLimit'         => (float)$s->get('monthlyLimit', 800),
            // Економіка
            'currencyName'         => $s->get('currencyName', 'бонуси'),
            'pointsPerUah'         => (float)$s->get('pointsPerUah', 10), // 10 балів = 1 грн знижки
        ];
    }

    public function getSetting(string $key)
    {
        return $this->getSettingsArray()[$key] ?? null;
    }

    /**
     * Вимкнення модуля не повинно видаляти бонусні баланси та історію.
     * Дані зберігаються, щоб повторне ввімкнення не обнулило рахунки користувачів.
     */
    public function disable()
    {
        parent::disable();
    }
}
