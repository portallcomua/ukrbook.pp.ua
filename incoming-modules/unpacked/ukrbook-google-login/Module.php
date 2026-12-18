<?php

namespace portallcomua\\ukrbookGoogleLogin;

use humhub\\modules\\ui\\icon\\widgets\\Icon;
use yii\\helpers\\Url;

class Module extends \\humhub\\components\\Module
{
    public $resourcesPath = 'resources';

    public function getConfigUrl()
    {
        return Url::to(['/ukrbook-google-login/admin']);
    }

    /**
     * Return the bundled module artwork shown in HumHub's module directory.
     *
     * @return string|null
     */
    public function getImage()
    {
        return $this->getPublishedUrl('/module_image.svg')
            ?: parent::getImage();
    }

    /**
     * Provide a recognizable icon in HumHub menus that use module icons.
     */
    public function getIcon(): Icon
    {
        return Icon::get('google');
    }
}
