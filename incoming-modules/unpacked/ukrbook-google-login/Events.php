<?php

namespace portallcomua\ukrbookGoogleLogin;

use Yii;
use humhub\modules\user\authclient\Collection;
use portallcomua\ukrbookGoogleLogin\authclient\GoogleAuth;
use portallcomua\ukrbookGoogleLogin\models\ConfigureForm;

class Events
{
    /**
     * Enforce one social provider only: UKRBook's Google OAuth client.
     *
     * HumHub merges default clients, configured clients and previously
     * instantiated clients. Removing only "google" is insufficient because
     * Facebook or a second configured provider may still be present.
     */
    public static function onAuthClientCollectionInit($event): void
    {
        /** @var Collection $collection */
        $collection = $event->sender;

        // Keep the native username/password login and our one Google client.
        // Remove every other external provider regardless of its module ID.
        foreach (array_keys($collection->getClients(false)) as $clientId) {
            if (!in_array($clientId, ['local', 'ukrbook-google'], true)) {
                $collection->removeClient($clientId);
            }
        }

        $settings = ConfigureForm::getInstance();
        $clientId = trim((string) $settings->clientId);
        $clientSecret = trim((string) $settings->getUsableClientSecret());

        if (!$settings->enabled || $clientId === '' || $clientSecret === '') {
            $collection->removeClient('ukrbook-google');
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
