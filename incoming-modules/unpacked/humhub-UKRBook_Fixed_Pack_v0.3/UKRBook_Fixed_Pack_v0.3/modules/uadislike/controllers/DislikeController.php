<?php
namespace humhub\modules\uadislike\controllers;

use Yii;
use humhub\components\Controller;
use humhub\modules\uadislike\models\Dislike;

class DislikeController extends Controller
{
    /** Перемикає дизлайк поточного користувача. Повертає JSON. */
    public function actionToggle()
    {
        $this->forcePostRequest();
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (Yii::$app->user->isGuest) {
            return ['success' => false, 'message' => Yii::t('UadislikeModule.base', 'Потрібно увійти.')];
        }

        $model = (string)Yii::$app->request->post('objectModel');
        $id = (int)Yii::$app->request->post('objectId');
        if ($model === '' || $id <= 0) {
            return ['success' => false];
        }

        $existing = Dislike::findOne([
            'object_model' => $model, 'object_id' => $id, 'created_by' => Yii::$app->user->id,
        ]);

        if ($existing) {
            $existing->delete();
            $disliked = false;
        } else {
            (new Dislike([
                'object_model' => $model,
                'object_id' => $id,
                'created_by' => Yii::$app->user->id,
                'created_at' => date('Y-m-d H:i:s'),
            ]))->save(false);
            $disliked = true;
        }

        return ['success' => true, 'disliked' => $disliked, 'count' => Dislike::countFor($model, $id)];
    }
}
