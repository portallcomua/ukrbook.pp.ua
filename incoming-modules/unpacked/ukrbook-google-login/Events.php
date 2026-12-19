<?php

namespace portallcomua\ukrbookGoogleLogin;

use humhub\modules\user\authclient\Collection;
use portallcomua\ukrbookGoogleLogin\authclient\GoogleAuth;
use portallcomua\ukrbookGoogleLogin\models\ConfigureForm;

class Events
{
    /**
     * Register the dedicated UKRBook Google client.
     * Remove HumHub's standard Google client to avoid duplicate buttons.
     */
    public static function onAuthClientCollectionInit($event): void
    {
        /** @var Collection $collection */
        $collection = $event->sender;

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
