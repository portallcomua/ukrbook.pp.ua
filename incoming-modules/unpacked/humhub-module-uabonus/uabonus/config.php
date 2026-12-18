<?php
use humhub\modules\uabonus\Events;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\widgets\TopMenu;

return [
    'id' => 'uabonus',
    'class' => humhub\modules\uabonus\Module::class,
    'namespace' => 'humhub\modules\uabonus',
    'events' => [
        // Нарахування балів після створення контенту
        ['class' => ContentActiveRecord::class,      'event' => ContentActiveRecord::EVENT_AFTER_INSERT, 'callback' => [Events::class, 'onContentCreated']],
        ['class' => ContentAddonActiveRecord::class, 'event' => ContentAddonActiveRecord::EVENT_AFTER_INSERT, 'callback' => [Events::class, 'onContentAddonCreated']],
        // Пункт у верхньому меню
        ['class' => TopMenu::class, 'event' => TopMenu::EVENT_INIT, 'callback' => [Events::class, 'onTopMenuInit']],
    ],
];
