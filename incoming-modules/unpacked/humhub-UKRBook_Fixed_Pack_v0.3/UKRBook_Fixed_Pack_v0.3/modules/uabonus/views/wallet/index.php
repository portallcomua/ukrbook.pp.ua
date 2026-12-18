<?php
use yii\helpers\Url;
use yii\widgets\LinkPager;
/** @var $wallet \humhub\modules\uabonus\models\BonusWallet */
$this->title = Yii::t('UabonusModule.base', 'Мої бонуси');
?>
<div class="ua-card" style="padding:20px;">
    <h4 style="margin-top:0;"><?= Yii::t('UabonusModule.base', 'Мій бонусний рахунок') ?></h4>
    <div style="display:flex;gap:32px;flex-wrap:wrap;margin:16px 0;">
        <div>
            <div class="text-muted" style="font-size:12px;"><?= Yii::t('UabonusModule.base', 'Доступно') ?></div>
            <div style="font-size:32px;font-weight:800;color:#0057B7;"><?= Yii::$app->formatter->asDecimal($wallet->balance, 2) ?></div>
        </div>
        <div>
            <div class="text-muted" style="font-size:12px;"><?= Yii::t('UabonusModule.base', 'Зароблено за весь час') ?></div>
            <div style="font-size:32px;font-weight:800;"><?= Yii::$app->formatter->asDecimal($wallet->lifetime_earned, 2) ?></div>
        </div>
        <div>
            <div class="text-muted" style="font-size:12px;"><?= Yii::t('UabonusModule.base', 'Приблизна цінність') ?></div>
            <div style="font-size:32px;font-weight:800;">
                <?= $settings['pointsPerUah'] > 0 ? Yii::$app->formatter->asDecimal($wallet->balance / $settings['pointsPerUah'], 2) : '—' ?> ₴
            </div>
        </div>
    </div>
    <a class="btn btn-primary" href="<?= Url::to(['/uabonus/reward/index']) ?>"><?= Yii::t('UabonusModule.base', 'Магазин винагород') ?></a>
</div>

<?php if ($redemptions): ?>
<div class="ua-card" style="padding:20px;margin-top:16px;">
    <h5><?= Yii::t('UabonusModule.base', 'Мої винагороди та промокоди') ?></h5>
    <table class="table">
        <thead><tr>
            <th><?= Yii::t('UabonusModule.base', 'Винагорода') ?></th>
            <th><?= Yii::t('UabonusModule.base', 'Код') ?></th>
            <th><?= Yii::t('UabonusModule.base', 'Статус') ?></th>
            <th><?= Yii::t('UabonusModule.base', 'Дата') ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($redemptions as $r): ?>
            <tr>
                <td><?= \yii\helpers\Html::encode($r->reward->title ?? '—') ?></td>
                <td><?= $r->code ? '<code>' . \yii\helpers\Html::encode($r->code) . '</code>' : '—' ?></td>
                <td><?= \yii\helpers\Html::encode($r->getStatusLabel()) ?></td>
                <td><?= Yii::$app->formatter->asDatetime($r->created_at) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="ua-card" style="padding:20px;margin-top:16px;">
    <h5><?= Yii::t('UabonusModule.base', 'Історія нарахувань') ?></h5>
    <table class="table">
        <thead><tr>
            <th><?= Yii::t('UabonusModule.base', 'Дата') ?></th>
            <th><?= Yii::t('UabonusModule.base', 'Джерело') ?></th>
            <th><?= Yii::t('UabonusModule.base', 'Українська, %') ?></th>
            <th class="text-end"><?= Yii::t('UabonusModule.base', 'Сума') ?></th>
            <th class="text-end"><?= Yii::t('UabonusModule.base', 'Баланс') ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($transactions->getModels() as $t): ?>
            <tr>
                <td><?= Yii::$app->formatter->asDatetime($t->created_at) ?></td>
                <td><?= \yii\helpers\Html::encode($t->getSourceLabel()) ?>
                    <?= $t->note ? '<span class="text-muted">— ' . \yii\helpers\Html::encode($t->note) . '</span>' : '' ?></td>
                <td><?= $t->ua_ratio !== null ? '<span class="ua-lang-badge">' . (int)$t->ua_ratio . '%</span>' : '—' ?></td>
                <td class="text-end" style="color:<?= $t->amount >= 0 ? '#31A24C' : '#E41E3F' ?>;font-weight:700;">
                    <?= ($t->amount > 0 ? '+' : '') . Yii::$app->formatter->asDecimal($t->amount, 2) ?>
                </td>
                <td class="text-end"><?= Yii::$app->formatter->asDecimal($t->balance_after, 2) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$transactions->getModels()): ?>
            <tr><td colspan="5" class="text-muted"><?= Yii::t('UabonusModule.base', 'Поки що порожньо. Напишіть допис українською — і бали з’являться тут.') ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= LinkPager::widget(['pagination' => $transactions->pagination]) ?>
</div>
