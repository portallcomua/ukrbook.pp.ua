<?php
namespace humhub\modules\uabonus\controllers;

use Yii;
use humhub\modules\admin\components\Controller;
use humhub\modules\uabonus\components\BonusService;
use humhub\modules\uabonus\models\ConfigureForm;
use humhub\modules\uabonus\models\BonusPartner;
use humhub\modules\uabonus\models\BonusReward;
use humhub\modules\uabonus\models\BonusTransaction;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;

/** Адмінка: правила нарахування, партнери, винагороди, ручні коригування. */
class AdminController extends Controller
{
    /** Налаштування правил нарахування. */
    public function actionIndex()
    {
        $model = (new ConfigureForm())->loadSettings();
        if ($model->load(Yii::$app->request->post()) && $model->saveSettings()) {
            $this->view->saved();
            return $this->redirect(['index']);
        }
        return $this->render('index', ['model' => $model]);
    }

    // ── Партнери ──────────────────────────────────────────────────────────
    public function actionPartners()
    {
        return $this->render('partners', [
            'partners' => BonusPartner::find()->orderBy(['title' => SORT_ASC])->all(),
        ]);
    }

    public function actionEditPartner($id = null)
    {
        $model = $id ? BonusPartner::findOne(['id' => (int)$id]) : new BonusPartner(['status' => 1]);
        if ($model === null) throw new NotFoundHttpException();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->view->saved();
            return $this->redirect(['partners']);
        }
        return $this->render('edit-partner', ['model' => $model]);
    }

    public function actionDeletePartner($id)
    {
        $this->forcePostRequest();
        BonusPartner::deleteAll(['id' => (int)$id]);
        return $this->redirect(['partners']);
    }

    // ── Винагороди ────────────────────────────────────────────────────────
    public function actionRewards()
    {
        return $this->render('rewards', [
            'rewards' => BonusReward::find()->orderBy(['cost' => SORT_ASC])->all(),
        ]);
    }

    public function actionEditReward($id = null)
    {
        $model = $id ? BonusReward::findOne(['id' => (int)$id]) : new BonusReward(['status' => 1, 'type' => BonusReward::TYPE_INTERNAL]);
        if ($model === null) throw new NotFoundHttpException();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->view->saved();
            return $this->redirect(['rewards']);
        }
        return $this->render('edit-reward', [
            'model' => $model,
            'partners' => BonusPartner::find()->where(['status' => 1])->all(),
        ]);
    }

    public function actionDeleteReward($id)
    {
        $this->forcePostRequest();
        BonusReward::deleteAll(['id' => (int)$id]);
        return $this->redirect(['rewards']);
    }

    // ── Транзакції та ручне коригування ───────────────────────────────────
    public function actionTransactions()
    {
        $provider = new ActiveDataProvider([
            'query' => BonusTransaction::find()->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 50],
        ]);
        return $this->render('transactions', ['provider' => $provider]);
    }

    public function actionAdjust()
    {
        $this->forcePostRequest();
        $userId = (int)Yii::$app->request->post('user_id');
        $amount = (float)Yii::$app->request->post('amount');
        $note = (string)Yii::$app->request->post('note');
        if ($userId && $amount != 0) {
            if ($amount > 0) {
                BonusService::credit($userId, $amount, 'admin', ['note' => $note]);
            } else {
                try { BonusService::debit($userId, abs($amount), 'admin', ['note' => $note]); }
                catch (\RuntimeException $e) { Yii::$app->session->setFlash('error', $e->getMessage()); }
            }
        }
        return $this->redirect(['transactions']);
    }
}
