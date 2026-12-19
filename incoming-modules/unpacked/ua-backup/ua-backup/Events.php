<?php
namespace humhub\modules\uabackup;
use Yii;
use yii\helpers\Url;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\ui\icon\widgets\Icon;
class Events
{
    public static function onAdminMenuInit($event)
    {
        if (!Yii::$app->user->isAdmin()) {
            return;
        }
        $event->sender->addEntry(new MenuLink([
            'label' => 'UA Backup',
            'url' => Url::to(['/ua-backup/admin/index']),
            'icon' => Icon::get('database'),
            'isActive' => Yii::$app->controller && Yii::$app->controller->module
                && Yii::$app->controller->module->id === 'ua-backup',
            'sortOrder' => 950,
        ]));
    }
}
