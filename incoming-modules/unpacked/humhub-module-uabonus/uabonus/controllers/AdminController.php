<?php
namespace humhub\modules\uabonus\controllers;
use Yii;
use humhub\modules\admin\components\Controller;
use humhub\modules\user\models\User;
use humhub\modules\uabonus\components\BonusService;
use humhub\modules\uabonus\models\ConfigureForm;
use humhub\modules\uabonus\models\BonusPartner;
use humhub\modules\uabonus\models\BonusReward;
use humhub\modules\uabonus\models\BonusTransaction;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
class AdminController extends Controller
{
    public function actionIndex()
    {
        $model=(new ConfigureForm())->loadSettings();
        if ($model->load(Yii::$app->request->post()) && $model->saveSettings()) { $this->view->saved(); return $this->redirect(['index']); }
        return $this->render('index',['model'=>$model]);
    }
    public function actionPartners() { return $this->render('partners',['partners'=>BonusPartner::find()->orderBy(['title'=>SORT_ASC])->all()]); }
    public function actionEditPartner($id=null)
    {
        $model=$id?BonusPartner::findOne(['id'=>(int)$id]):new BonusPartner(['status'=>1]);
        if (!$model) throw new NotFoundHttpException();
        if ($model->load(Yii::$app->request->post()) && $model->save()) { $this->view->saved(); return $this->redirect(['partners']); }
        return $this->render('edit-partner',['model'=>$model]);
    }
    public function actionDeletePartner($id)
    {
        $this->forcePostRequest(); $model=BonusPartner::findOne(['id'=>(int)$id]);
        if ($model) { $model->status=0; $model->save(false,['status']); Yii::$app->session->setFlash('success',Yii::t('UabonusModule.base','Партнера деактивовано. Історію збережено.')); }
        return $this->redirect(['partners']);
    }
    public function actionRewards() { return $this->render('rewards',['rewards'=>BonusReward::find()->orderBy(['cost'=>SORT_ASC])->all()]); }
    public function actionEditReward($id=null)
    {
        $model=$id?BonusReward::findOne(['id'=>(int)$id]):new BonusReward(['status'=>1,'type'=>BonusReward::TYPE_INTERNAL]);
        if (!$model) throw new NotFoundHttpException();
        if ($model->load(Yii::$app->request->post()) && $model->save()) { $this->view->saved(); return $this->redirect(['rewards']); }
        return $this->render('edit-reward',['model'=>$model,'partners'=>BonusPartner::find()->where(['status'=>1])->all()]);
    }
    public function actionDeleteReward($id)
    {
        $this->forcePostRequest(); $model=BonusReward::findOne(['id'=>(int)$id]);
        if ($model) { $model->status=0; $model->save(false,['status']); Yii::$app->session->setFlash('success',Yii::t('UabonusModule.base','Винагороду деактивовано. Історію збережено.')); }
        return $this->redirect(['rewards']);
    }
    public function actionTransactions()
    {
        $provider=new ActiveDataProvider(['query'=>BonusTransaction::find()->orderBy(['id'=>SORT_DESC]),'pagination'=>['pageSize'=>50]]);
        return $this->render('transactions',['provider'=>$provider]);
    }
    public function actionAdjust()
    {
        $this->forcePostRequest();
        $userId=(int)Yii::$app->request->post('user_id'); $amount=(float)Yii::$app->request->post('amount'); $note=mb_substr(trim((string)Yii::$app->request->post('note')),0,255);
        if (!$userId || !is_finite($amount) || $amount==0 || abs($amount)>100000 || !User::findOne($userId)) {
            Yii::$app->session->setFlash('error',Yii::t('UabonusModule.base','Перевірте ID користувача та суму (від 0,01 до 100000).'));
            return $this->redirect(['transactions']);
        }
        try {
            $meta=['note'=>$note];
            $result=$amount>0?BonusService::credit($userId,$amount,'admin',$meta):BonusService::debit($userId,abs($amount),'admin',$meta);
            if ($result===null) throw new \RuntimeException('Не вдалося зберегти операцію.');
            Yii::$app->session->setFlash('success',Yii::t('UabonusModule.base','Баланс успішно скориговано.'));
        } catch (\Throwable $e) {
            Yii::error('uabonus admin adjustment: '.$e->getMessage(),'uabonus');
            Yii::$app->session->setFlash('error',$e->getMessage()===Yii::t('UabonusModule.base','Недостатньо бонусів на рахунку.')?$e->getMessage():Yii::t('UabonusModule.base','Не вдалося скоригувати баланс.'));
        }
        return $this->redirect(['transactions']);
    }
}
