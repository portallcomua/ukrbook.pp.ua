<?php

namespace humhub\modules\custom_translator;

use humhub\modules\ui\menu\MenuLink;
use Yii;
use yii\helpers\Url;
use Throwable;

class Events
{
    /**
     * Add a small Google Translate shortcut to the HumHub 1.19 administration menu.
     * A menu integration failure must not break the administration pages.
     */
    public static function onAdminMenuInit($event)
    {
        try {
            if (!Yii::$app->user->isAdmin()) {
                return;
            }

            $controller = Yii::$app->controller;
            $currentModule = $controller ? $controller->module : null;

            $event->sender->addEntry(new MenuLink([
                'label' => 'Google Translate',
                'url' => Url::to(['/custom_translator/admin/index']),
                'icon' => 'language',
                'isActive' => $currentModule && $currentModule->id === 'custom_translator',
                'isVisible' => true,
                'sortOrder' => 650,
            ]));
        } catch (Throwable $e) {
            Yii::error($e, 'custom_translator');
        }
    }
}
