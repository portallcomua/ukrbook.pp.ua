<?php

use yii\helpers\Html;

/** @var string $url */
/** @var string $title */

echo Html::a(
    '<i class="fa fa-share-nodes" aria-hidden="true"></i> ' . Html::encode($title),
    '#',
    [
        'class' => 'ukrbook-share-link',
        'data-url' => $url,
        'data-title' => Yii::t('UkrbookCoreModule.base', 'Share this post'),
        'role' => 'button',
        'aria-label' => $title,
    ]
);
