<?php

use humhub\modules\admin\widgets\AdminMenu;
use humhub\modules\custom_translator\Events;

return [
    'id' => 'custom_translator',
    'class' => 'humhub\modules\custom_translator\Module',
    'namespace' => 'humhub\modules\custom_translator',
    'events' => [
        [
            'class' => AdminMenu::class,
            'event' => AdminMenu::EVENT_INIT,
            'callback' => [Events::class, 'onAdminMenuInit']
        ],
    ],
];
