<?php

namespace portallcomua\ukrbookGoogleLogin;

use humhub\components\Event;
use humhub\modules\user\authclient\Collection;
use portallcomua\ukrbookGoogleLogin\authclient\GoogleAuth;
use portallcomua\ukrbookGoogleLogin\models\ConfigureForm;

class Events
{
    /**
     * Register the Google OAuth client after HumHub initializes auth clients.
     *
     * @param Event $event
     */
    public static function onAuthClientCollectionInit($event): void
    {
        /** @var Collection $collection */
        $collection = $event->sender;
        $settings = ConfigureForm::getInstance();

        if (
            !$settings->enabled
            || trim((string)$settings->clientId) === ''
            || trim((string)$settings->getUsableClientSecret()) === ''
        ) {
            return;
        }

        $collection->setClient('ukrbook-google', [
            'class' => GoogleAuth::class,
            'clientId' => trim((string)$settings->clientId),
            'clientSecret' => $settings->getUsableClientSecret(),
            'scope' => ['openid', 'email', 'profile'],
        ]);
    }
}
