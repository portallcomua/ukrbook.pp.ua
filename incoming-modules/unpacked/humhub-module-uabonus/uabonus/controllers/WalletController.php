<?php
namespace humhub\modules\uabonus\controllers;

use Yii;
use humhub\components\Controller;
use humhub\modules\uabonus\components\BonusService;
use humhub\modules\uabonus\models\BonusTransaction;
use humhub\modules\uabonus\models\BonusRedemption;
use yii\data\ActiveDataProvider;

/** Гаманець користувача: баланс, історія, видані промокоди. */
class WalletController extends Controller
{
    public function beforeAction($action)
    {
        $this->forcePostRequest = false;
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['/user/auth/login']);
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $userId = Yii::$app->user->id;
        $wallet = BonusService::wallet($userId);

        $transactions = new ActiveDataProvider([
            'query' => BonusTransaction::find()->where(['user_id' => $userId])->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        $redemptions = BonusRedemption::find()
            ->where(['user_id' => $userId])
            ->orderBy(['id' => SORT_DESC])
            ->limit(20)->all();

        return $this->render('index', [
            'wallet' => $wallet,
            'transactions' => $transactions,
            'redemptions' => $redemptions,
            'settings' => BonusService::settings(),
        ]);
    }
}
