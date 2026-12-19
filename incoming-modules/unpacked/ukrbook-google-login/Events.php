<?php

namespace portallcomua\\ukrbookGoogleLogin;

use humhub\\modules\\user\\authclient\\Collection;
use portallcomua\\ukrbookGoogleLogin\\authclient\\GoogleAuth;
use portallcomua\\ukrbookGoogleLogin\\models\\ConfigureForm;

class Events
{
    /**
     * Register the dedicated UKRBook Google client.
     *
     * HumHub may also have a separately configured client with the ID "google".
     * Remove it so the login page cannot send users through the wrong callback.
     */
    public static function onAuthClientCollectionInit($event): void
    {
        /** @var Collection $collection */
        $collection = $event->sender;

        // The module owns the Google login flow and its callback ID.
        if ($collection->hasClient('google')) {
            $collection->removeClient('google');
        }

        $settings = ConfigureForm::getInstance();
        $clientId = trim((string) $settings->clientId);
        $clientSecret = trim((string) $settings->getUsableClientSecret());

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
