<?php
namespace portallcomua\ukrbookGoogleLogin\controllers;
use humhub\modules\admin\components\Controller;
use portallcomua\ukrbookGoogleLogin\models\ConfigureForm;
use Yii;
class AdminController extends Controller
{
    public function actionIndex()
    {
        $model = ConfigureForm::getInstance();
        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->saveSettings()) {
            $this->view->saved();
        }
        return $this->render('index', ['model' => $model]);
    }
}
