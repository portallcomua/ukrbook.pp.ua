<?php

use humhub\modules\user\authclient\Collection;
use portallcomua\ukrbookGoogleLogin\Events;

return [
    'id' => 'ukrbook-google-login',
    'class' => portallcomua\ukrbookGoogleLogin\Module::class,
    'namespace' => 'portallcomua\ukrbookGoogleLogin',
    'events' => [
        [
            'class' => Collection::class,
            'event' => Collection::EVENT_AFTER_CLIENTS_SET,
            'callback' => [Events::class, 'onAuthClientCollectionInit'],
        ],
    ],
];