<?php
/** Права колонка: віджет бонусів (якщо модуль увімкнено) + онлайн-користувачі. */
?>
<?php if (Yii::$app->hasModule('uabonus') && !Yii::$app->user->isGuest): ?>
    <?= \humhub\modules\uabonus\widgets\WalletWidget::widget() ?>
<?php endif; ?>

<div class="ua-card" style="padding:16px;margin-top:16px;">
    <h5 style="margin:0 0 8px;">Спільнота</h5>
    <p class="text-muted" style="margin:0;font-size:13px;">
        Пишіть українською — і отримуйте бонуси за кожен допис та коментар.
    </p>
</div>
