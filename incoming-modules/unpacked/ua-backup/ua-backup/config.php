<?php
use humhub\modules\admin\widgets\AdminMenu;
use humhub\modules\uabackup\Events;
return [
    'id' => 'ua-backup',
    'class' => humhub\modules\uabackup\Module::class,
    'namespace' => 'humhub\modules\uabackup',
    'events' => [
        ['class' => AdminMenu::class, 'event' => AdminMenu::EVENT_INIT, 'callback' => [Events::class, 'onAdminMenuInit']],
    ],
];
