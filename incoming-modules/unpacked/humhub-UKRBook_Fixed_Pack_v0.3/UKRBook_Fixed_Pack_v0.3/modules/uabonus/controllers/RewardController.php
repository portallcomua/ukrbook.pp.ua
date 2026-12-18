<?php
namespace humhub\modules\uabonus\controllers;

use Yii;
use humhub\components\Controller;
use humhub\modules\uabonus\components\BonusService;
use humhub\modules\uabonus\models\BonusReward;
use humhub\modules\uabonus\models\BonusRedemption;

/** Магазин винагород для користувачів. */
class RewardController extends Controller
{
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['/user/auth/login']);
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'rewards' => BonusReward::find()->where(['status' => 1])->orderBy(['cost' => SORT_ASC])->all(),
            'wallet' => BonusService::wallet(Yii::$app->user->id),
            'settings' => BonusService::settings(),
        ]);
    }

    public function actionRedeem($id)
    {
        $this->forcePostRequest();
        $reward = BonusReward::findOne(['id' => (int)$id]);
        if ($reward === null || !$reward->isAvailable()) {
            Yii::$app->session->setFlash('error', Yii::t('UabonusModule.base', 'Винагорода недоступна.'));
            return $this->redirect(['index']);
        }

        $userId = Yii::$app->user->id;
        try {
            BonusService::debit($userId, (float)$reward->cost, 'redeem', [
                'note' => $reward->title,
                'object_id' => $reward->id,
                'object_model' => BonusReward::class,
            ]);
        } catch (\RuntimeException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(['index']);
        }

        $code = $reward->popPromoCode();
        if ($reward->stock !== null) {
            $reward->stock = max(0, $reward->stock - 1);
            $reward->save(false, ['stock']);
        }

        $redemption = new BonusRedemption([
            'user_id' => $userId,
            'reward_id' => $reward->id,
            'cost' => $reward->cost,
            'code' => $code,
            'status' => 'issued',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $redemption->save(false);

        Yii::$app->session->setFlash('success', $code
            ? Yii::t('UabonusModule.base', 'Готово! Ваш промокод: {code}', ['code' => $code])
            : Yii::t('UabonusModule.base', 'Готово! Винагороду активовано.'));

        return $this->redirect(['/uabonus/wallet/index']);
    }
}
