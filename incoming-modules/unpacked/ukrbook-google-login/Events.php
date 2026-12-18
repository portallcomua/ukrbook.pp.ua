<?php

namespace portallcomua\\ukrbookGoogleLogin;

use humhub\\components\\Event;
use humhub\\modules\\user\\authclient\\Collection;
use portallcomua\\ukrbookGoogleLogin\\authclient\\GoogleAuth;
use portallcomua\\ukrbookGoogleLogin\\models\\ConfigureForm;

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
        $clientSecret = trim((string) $settings->getUsableClientSecret());
        $clientId = trim((string) $settings->clientId);

        if (!$settings->enabled || $clientId === '' || $clientSecret === '') {
            return;
        }

        $collection->setClient('ukrbook-google', [
            'class' => GoogleAuth::class,
            'clientId' => $clientId,
            'clientSecret' => $clientSecret,
            'scope' => 'openid email profile',
        ]);
    }
}
