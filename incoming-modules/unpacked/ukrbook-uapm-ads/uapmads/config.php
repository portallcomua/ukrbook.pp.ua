<?php
use humhub\components\View;
use humhub\modules\uapmads\Events;

return [
    'id' => 'uapmads',
    'class' => humhub\modules\uapmads\Module::class,
    'namespace' => 'humhub\modules\uapmads',
    'params' => [
        'projectSlug' => 'ukrbook',
        'endpoint' => 'https://uaserver.pp.ua/wp-json/uapm/v1/ad/',
    ],
    'events' => [
        [
            'class' => View::class,
            'event' => View::EVENT_BEGIN_PAGE,
            'callback' => [Events::class, 'onViewBeginPage'],
        ],
    ],
];
