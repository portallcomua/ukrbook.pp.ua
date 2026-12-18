<?php

use humhub\components\Application;
use humhub\modules\content\widgets\WallEntryLinks;
use ukrbook\modules\core\Events;

return [
    'id' => 'ukrbook-core',
    'class' => 'ukrbook\\modules\\core\\Module',
    'namespace' => 'ukrbook\\modules\\core',
    'events' => [
        [Application::class, Application::EVENT_BEFORE_REQUEST, [Events::class, 'onBeforeRequest']],
        [WallEntryLinks::class, WallEntryLinks::EVENT_INIT, [Events::class, 'onWallEntryLinks']],
    ],
];
