<?php
use humhub\modules\user\authclient\Collection;

return [
    'id' => 'ukrbook-google-login',
    'class' => 'portallcomua\ukrbookGoogleLogin\Module',
    'namespace' => 'portallcomua\ukrbookGoogleLogin',
    'events' => [
        [Collection::class, Collection::EVENT_AFTER_CLIENTS_SET, [\portallcomua\ukrbookGoogleLogin\Events::class, 'onAuthClientCollectionInit']],
    ],
];
