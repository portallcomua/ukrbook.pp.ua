<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = Yii::t('UabonusModule.base', 'Магазин винагород');
?>
<div class="ua-card" style="padding:20px;">
    <h4 style="margin-top:0;"><?= Yii::t('UabonusModule.base', 'Магазин винагород') ?></h4>
    <p class="text-muted">
        <?= Yii::t('UabonusModule.base', 'Ваш баланс: {n} {cur}', [
            'n' => Yii::$app->formatter->asDecimal($wallet->balance, 2),
            'cur' => $settings['currencyName'],
        ]) ?>
    </p>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px;margin-top:16px;">
<?php foreach ($rewards as $reward): ?>
    <div class="ua-card" style="padding:16px;display:flex;flex-direction:column;gap:8px;">
        <?php if ($reward->image_url): ?>
            <img src="<?= Html::encode($reward->image_url) ?>" alt="<?= Html::encode($reward->title) ?>" style="width:100%;border-radius:8px;">
        <?php endif; ?>
        <strong><?= Html::encode($reward->title) ?></strong>
        <span class="ua-lang-badge"><?= Html::encode($reward->getTypeLabel()) ?></span>
        <?php if ($reward->partner): ?>
            <span class="text-muted" style="font-size:12px;"><?= Html::encode($reward->partner->title) ?></span>
        <?php endif; ?>
        <p class="text-muted" style="font-size:13px;margin:0;"><?= nl2br(Html::encode((string)$reward->description)) ?></p>
        <div style="margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:8px;">
            <strong style="color:#0057B7;"><?= Yii::$app->formatter->asDecimal($reward->cost, 2) ?></strong>
            <?php if (!$reward->isAvailable()): ?>
                <span class="text-muted"><?= Yii::t('UabonusModule.base', 'Немає в наявності') ?></span>
            <?php elseif ($wallet->balance < $reward->cost): ?>
                <span class="text-muted"><?= Yii::t('UabonusModule.base', 'Не вистачає балів') ?></span>
            <?php else: ?>
                <?= Html::beginForm(Url::to(['/uabonus/reward/redeem', 'id' => $reward->id]), 'post') ?>
                    <?= Html::submitButton(Yii::t('UabonusModule.base', 'Обміняти'), ['class' => 'btn btn-sm btn-primary']) ?>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
</div>
