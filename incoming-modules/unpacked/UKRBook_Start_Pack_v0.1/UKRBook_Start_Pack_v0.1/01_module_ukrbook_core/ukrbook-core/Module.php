<?php

namespace ukrbook\modules\core;

class Module extends \humhub\components\Module
{
    public $resourcesPath = 'resources';

    public function getName()
    {
        return 'UKRBook Core';
    }

    public function getDescription()
    {
        return 'Брендові стилі UKRBook та кнопка поширення дописів.';
    }
}
