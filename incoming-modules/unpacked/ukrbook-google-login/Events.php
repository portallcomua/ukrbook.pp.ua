<?php
namespace portallcomua\ukrbookGoogleLogin;
use humhub\components\Event;
use humhub\modules\user\authclient\Collection;
use portallcomua\ukrbookGoogleLogin\authclient\GoogleAuth;
use portallcomua\ukrbookGoogleLogin\models\ConfigureForm;
class Events
{
    public static function onAuthClientCollectionInit(Event $event)
    {
        /** @var Collection $collection */
        $collection = $event->sender;
        $settings = ConfigureForm::getInstance();
        $secret = $settings->getUsableClientSecret();
        if (!$settings->enabled || $settings->clientId === '' || $secret === '') {
            return;
        }
        $collection->setClient('ukrbook-google', [
            'class' => GoogleAuth::class,
            'clientId' => $settings->clientId,
            'clientSecret' => $secret,
            'scope' => ['openid', 'email', 'profile'],
        ]);
    }
}
