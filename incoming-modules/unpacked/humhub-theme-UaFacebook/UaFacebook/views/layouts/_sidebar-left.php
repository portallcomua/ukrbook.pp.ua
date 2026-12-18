<?php
/** Ліве меню у стилі Facebook. Пункти можна змінювати вільно. */
use yii\helpers\Url;

$items = [
    ['Стрічка',        Url::to(['/dashboard/dashboard']),        'newspaper'],
    ['Мій профіль',    Url::to(['/user/profile']),               'user'],
    ['Спільноти',      Url::to(['/space/browse']),               'users'],
    ['Люди',           Url::to(['/directory/directory/members']),'address-book'],
    ['Мої бонуси',     Url::to(['/uabonus/wallet']),             'coins'],
    ['Магазин винагород', Url::to(['/uabonus/reward']),          'gift'],
];
$current = Yii::$app->request->url;
?>
<nav class="ua-card ua-nav" style="padding:8px;">
    <?php foreach ($items as [$label, $url, $icon]): ?>
        <a href="<?= $url ?>" class="<?= strpos($current, $url) === 0 ? 'active' : '' ?>">
            <i class="fa fa-<?= $icon ?>" aria-hidden="true"></i>
            <span><?= Yii::t('UaFacebookTheme.base', $label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
