<?php

namespace humhub\\modules\\custom_translator;

use humhub\\modules\\ui\\menu\\MenuLink;
use Yii;
use yii\\helpers\\Url;
use Throwable;

class Events
{
    /**
     * Add the translator shortcut to the HumHub 1.19 administration menu.
     *
     * Use the current MenuLink API; the legacy addItem() method was removed.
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
                'label' => 'Локалізація (Переклад)',
                'url' => Url::to(['/custom_translator/admin/index']),
                'icon' => 'language',
                'isActive' => $currentModule && $currentModule->id === 'custom_translator',
                'isVisible' => true,
                'sortOrder' => 650,
            ]));
        } catch (Throwable $e) {
            // A menu integration problem must never break the admin page.
            Yii::error($e, 'custom_translator');
        }
    }
}
