<?php
/** Класи вказані рядками — безпечно для будь-якої версії HumHub 1.16+. */
use ukrbook\modules\core\Events;

return [
    'id' => 'ukrbook-core',
    'class' => 'ukrbook\\modules\\core\\Module',
    'namespace' => 'ukrbook\\modules\\core',
    'events' => [
        ['class' => 'humhub\\components\\Application', 'event' => 'beforeRequest', 'callback' => [Events::class, 'onBeforeRequest']],
        ['class' => 'humhub\\modules\\content\\widgets\\WallEntryLinks', 'event' => 'init', 'callback' => [Events::class, 'onWallEntryLinks']],
    ],
];
