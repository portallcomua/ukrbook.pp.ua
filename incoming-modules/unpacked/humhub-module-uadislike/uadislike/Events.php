<?php
namespace humhub\modules\uadislike;

use humhub\modules\uadislike\widgets\DislikeLink;

class Events
{
    /** Додає кнопку «Не подобається» в панель дій під дописом. */
    public static function onWallEntryControlsInit($event)
    {
        $object = $event->sender->object ?? null;
        if ($object === null) return;
        $event->sender->addWidget(DislikeLink::class, ['object' => $object], ['sortOrder' => 105]);
    }
}
