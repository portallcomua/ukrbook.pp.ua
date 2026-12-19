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
        $userId = (int)Yii::$app->user->id;
        $db = Yii::$app->db;
        $tx = $db->beginTransaction();

        try {
            // Блокуємо рядок винагороди, щоб два паралельні запити
            // не отримали один і той самий промокод або останню одиницю запасу.
            $reward = BonusReward::find()->where(['id' => (int)$id])->forUpdate()->one();
            if ($reward === null || !$reward->isAvailable()) {
                throw new \RuntimeException(Yii::t('UabonusModule.base', 'Винагорода недоступна.'));
            }

            // Списання та видача коду входять до однієї транзакції:
            // якщо будь-який крок не вдасться, баланс і промокод відкотяться.
            BonusService::debit($userId, (float)$reward->cost, 'redeem', [
                'note' => $reward->title,
                'object_id' => $reward->id,
                'object_model' => BonusReward::class,
            ]);

            $code = $reward->popPromoCode();
            if ($reward->stock !== null) {
                $reward->stock = max(0, $reward->stock - 1);
                if (!$reward->save(false, ['stock'])) {
                    throw new \RuntimeException('Не вдалося оновити залишок винагороди.');
                }
            }

            $redemption = new BonusRedemption([
                'user_id' => $userId,
                'reward_id' => $reward->id,
                'cost' => $reward->cost,
                'code' => $code,
                'status' => 'issued',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if (!$redemption->save()) {
                throw new \RuntimeException('Не вдалося зберегти видану винагороду.');
            }

            $tx->commit();
            Yii::$app->session->setFlash('success', $code
                ? Yii::t('UabonusModule.base', 'Готово! Ваш промокод: {code}', ['code' => $code])
                : Yii::t('UabonusModule.base', 'Готово! Винагороду активовано.'));
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error('uabonus redemption: ' . $e->getMessage(), 'uabonus');
            $safeMessage = $e instanceof \\RuntimeException && in_array($e->getMessage(), [
                Yii::t('UabonusModule.base', 'Винагорода недоступна.'),
                Yii::t('UabonusModule.base', 'Недостатньо бонусів на рахунку.'),
            ], true) ? $e->getMessage() : Yii::t('UabonusModule.base', 'Не вдалося обміняти бонуси. Спробуйте ще раз.');
            Yii::$app->session->setFlash('error', $safeMessage);
        }

        return $this->redirect(['/uabonus/wallet/index']);
    }
}
