<?php

namespace portallcomua\\ukrbookGoogleLogin;

use humhub\\modules\\user\\authclient\\Collection;
use portallcomua\\ukrbookGoogleLogin\\authclient\\GoogleAuth;
use portallcomua\\ukrbookGoogleLogin\\models\\ConfigureForm;

class Events
{
    /**
     * Keep only the dedicated UKRBook Google client.
     * Remove HumHub's built-in Google and Facebook clients to prevent
     * duplicate/disabled social-login buttons on the login page.
     */
    public static function onAuthClientCollectionInit($event): void
    {
        /** @var Collection $collection */
        $collection = $event->sender;

        foreach (['google', 'facebook'] as $clientId) {
            if ($collection->hasClient($clientId)) {
                $collection->removeClient($clientId);
            }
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
