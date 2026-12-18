<?php
/** Класи вказані рядками, щоб відсутність класу в іншій версії HumHub не ламала сайт. */
use humhub\modules\uadislike\Events;

return [
    'id' => 'uadislike',
    'class' => 'humhub\\modules\\uadislike\\Module',
    'namespace' => 'humhub\\modules\\uadislike',
    'events' => [
        ['class' => 'humhub\\modules\\content\\widgets\\WallEntryControls', 'event' => 'init', 'callback' => [Events::class, 'onWallEntryControlsInit']],
        ['class' => 'humhub\\modules\\content\\widgets\\WallEntryLinks', 'event' => 'init', 'callback' => [Events::class, 'onWallEntryControlsInit']],
    ],
];
