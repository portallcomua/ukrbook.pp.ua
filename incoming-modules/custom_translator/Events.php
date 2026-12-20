<?php

namespace humhub\modules\custom_translator;

use Yii;
use yii\helpers\Url;

class Events
{
    public static function onAdminMenuInit($event)
    {
        if (!Yii::$app->user->isAdmin()) {
            return;
        }

        $event->sender->addItem([
            'label' => 'Локалізація (Переклад)',
            'url' => Url::to(['/custom_translator/admin/index']),
            'group' => 'manage',
            'icon' => '<i class="fa fa-language"></i>',
            'isActive' => (Yii::$app->controller->module && Yii::$app->controller->module->id === 'custom_translator'),
            'sortOrder' => 650,
        ]);
    }
}
