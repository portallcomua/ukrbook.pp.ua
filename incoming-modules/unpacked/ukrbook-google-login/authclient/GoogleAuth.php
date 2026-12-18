<?php

namespace portallcomua\\ukrbookGoogleLogin\\authclient;

use Yii;
use yii\\authclient\\clients\\Google;

class GoogleAuth extends Google
{
    protected function defaultViewOptions()
    {
        return [
            'popupWidth' => 860,
            'popupHeight' => 560,
            'cssIcon' => 'fa fa-google',
            'buttonBackgroundColor' => '#ffffff',
            'buttonColor' => '#333333',
        ];
    }

    protected function initUserAttributes()
    {
        $attributes = parent::initUserAttributes();
        $verified = $attributes['verified_email'] ?? $attributes['email_verified'] ?? null;

        if ($verified !== null && !filter_var($verified, FILTER_VALIDATE_BOOLEAN)) {
            unset($attributes['email']);
        }

        $username = trim((string) ($attributes['name'] ?? ''));
        if ($username === '' && !empty($attributes['email'])) {
            $username = (string) strstr($attributes['email'], '@', true);
        }

        $username = preg_replace('/[^\\p{L}\\d_\\-@.]+/u', '.', $username);
        $userModule = Yii::$app->getModule('user');
        $maxLength = (int) ($userModule->maximumUsernameLength ?? 30);
        $username = mb_substr(trim((string) $username, '.'), 0, max(1, $maxLength));

        if ($username !== '') {
            $attributes['username'] = $username;
        }

        return $attributes;
    }

    protected function defaultNormalizeUserAttributeMap()
    {
        return [
            'id' => static function (array $attributes) {
                return $attributes['id'] ?? $attributes['sub'] ?? null;
            },
            'firstname' => 'given_name',
            'lastname' => 'family_name',
            'email' => 'email',
        ];
    }
}
