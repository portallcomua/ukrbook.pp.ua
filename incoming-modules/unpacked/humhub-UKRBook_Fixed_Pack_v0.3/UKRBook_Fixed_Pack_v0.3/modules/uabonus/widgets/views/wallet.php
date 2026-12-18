<?php
use yii\helpers\Url;
/** @var $wallet \humhub\modules\uabonus\models\BonusWallet */
?>
<div class="ua-bonus-widget">
    <div style="font-size:13px;opacity:.85;"><?= Yii::t('UabonusModule.base', 'Мої бонуси') ?></div>
    <div class="ua-bonus-balance"><?= Yii::$app->formatter->asDecimal($wallet->balance, 2) ?></div>
    <div style="font-size:12px;opacity:.85;">
        <?= Yii::t('UabonusModule.base', 'Сьогодні нараховано: {n}', ['n' => Yii::$app->formatter->asDecimal($todayEarned, 2)]) ?>
    </div>
    <div style="margin-top:12px;display:flex;gap:8px;">
        <a class="btn btn-sm btn-light" href="<?= Url::to(['/uabonus/wallet/index']) ?>"><?= Yii::t('UabonusModule.base', 'Історія') ?></a>
        <a class="btn btn-sm btn-warning" href="<?= Url::to(['/uabonus/reward/index']) ?>"><?= Yii::t('UabonusModule.base', 'Витратити') ?></a>
    </div>
</div>
