<?php

namespace humhub\modules\custom_translator;

use humhub\components\Module as BaseModule;
use yii\helpers\Url;

class Module extends BaseModule
{
    public function getConfigUrl()
    {
        return Url::to(['/custom_translator/admin/index']);
    }
}
