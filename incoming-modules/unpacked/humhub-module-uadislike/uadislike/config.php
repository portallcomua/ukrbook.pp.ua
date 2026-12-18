<?php
use humhub\modules\uadislike\Events;
use humhub\modules\content\widgets\WallEntryControls;

return [
    'id' => 'uadislike',
    'class' => humhub\modules\uadislike\Module::class,
    'namespace' => 'humhub\modules\uadislike',
    'events' => [
        ['class' => WallEntryControls::class, 'event' => WallEntryControls::EVENT_INIT, 'callback' => [Events::class, 'onWallEntryControlsInit']],
    ],
];
