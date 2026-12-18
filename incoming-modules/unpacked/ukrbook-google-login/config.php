<?php

use humhub\modules\user\authclient\Collection;
use portallcomua\ukrbookGoogleLogin\Events;

return [
    'id' => 'ukrbook-google-login',
    'class' => portallcomua\ukrbookGoogleLogin\Module::class,
    'namespace' => 'portallcomua\\ukrbookGoogleLogin',
    'events' => [
        [
            Collection::class,
            Collection::EVENT_AFTER_CLIENTS_SET,
            [Events::class, 'onAuthClientCollectionInit'],
        ],
    ],
];
