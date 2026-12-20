<?php
namespace humhub\modules\uapmads\assets;

use humhub\assets\AppAsset;
use yii\web\AssetBundle;

class UapmAdsAsset extends AssetBundle
{
    public $sourcePath = '@humhub/modules/uapmads/resources';
    public $css = ['css/uapm-ads.css'];
    public $js = ['js/uapm-ads.js'];
    public $depends = [AppAsset::class];
}
