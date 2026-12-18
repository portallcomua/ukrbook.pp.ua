<?php
namespace portallcomua\ukrbookGoogleLogin;
use yii\helpers\Url;
class Module extends \humhub\components\Module
{
    public function getConfigUrl()
    {
        return Url::to(['/ukrbook-google-login/admin']);
    }
}
