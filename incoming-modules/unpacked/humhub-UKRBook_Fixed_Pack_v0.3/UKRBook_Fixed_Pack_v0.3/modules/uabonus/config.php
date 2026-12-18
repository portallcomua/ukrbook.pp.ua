<?php
/**
 * Реєстрація подій модуля uabonus.
 * Класи вказані РЯДКАМИ навмисно: якщо в конкретній версії HumHub клас
 * має іншу назву, подія просто не спрацює, а сайт не впаде з фатальною помилкою.
 */
use humhub\modules\uabonus\Events;

return [
    'id' => 'uabonus',
    'class' => 'humhub\\modules\\uabonus\\Module',
    'namespace' => 'humhub\\modules\\uabonus',
    'events' => [
        ['class' => 'humhub\\modules\\content\\components\\ContentActiveRecord', 'event' => 'afterInsert', 'callback' => [Events::class, 'onContentCreated']],
        ['class' => 'humhub\\modules\\content\\components\\ContentAddonActiveRecord', 'event' => 'afterInsert', 'callback' => [Events::class, 'onContentAddonCreated']],
        ['class' => 'humhub\\widgets\\TopMenu', 'event' => 'init', 'callback' => [Events::class, 'onTopMenuInit']],
        ['class' => 'humhub\\modules\\ui\\menu\\widgets\\LeftNavigation', 'event' => 'init', 'callback' => [Events::class, 'onTopMenuInit']],
    ],
];
