<?php
namespace humhub\modules\uabonus\widgets;

use Yii;
use humhub\components\Widget;
use humhub\modules\uabonus\components\BonusService;

/** Компактний віджет балансу для правої колонки теми. */
class WalletWidget extends Widget
{
    public function run()
    {
        if (Yii::$app->user->isGuest) return '';
        $settings = BonusService::settings();
        return $this->render('wallet', [
            'wallet' => BonusService::wallet(Yii::$app->user->id),
            'settings' => $settings,
            'todayEarned' => BonusService::earnedSince(Yii::$app->user->id, date('Y-m-d 00:00:00')),
        ]);
    }
}
