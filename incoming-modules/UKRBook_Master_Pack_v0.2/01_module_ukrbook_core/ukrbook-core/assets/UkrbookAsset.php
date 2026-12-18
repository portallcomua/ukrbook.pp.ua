<?php

namespace ukrbook\modules\core\assets;

use yii\web\AssetBundle;

class UkrbookAsset extends AssetBundle
{
    public $sourcePath = '@ukrbook-core/resources';

    public $css = [
        'css/ukrbook.css',
    ];

    public $js = [
        'js/ukrbook-share.js',
    ];

    public $depends = [
        'humhub\\assets\\AppAsset',
    ];
}
