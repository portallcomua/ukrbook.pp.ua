<?php use yii\helpers\Url; $c = Yii::$app->controller->action->id; ?>
<ul class="nav nav-tabs" style="margin-bottom:16px;">
    <li class="nav-item"><a class="nav-link <?= $c === 'index' ? 'active' : '' ?>" href="<?= Url::to(['index']) ?>"><?= Yii::t('UabonusModule.base', 'Правила нарахування') ?></a></li>
    <li class="nav-item"><a class="nav-link <?= str_contains($c, 'partner') ? 'active' : '' ?>" href="<?= Url::to(['partners']) ?>"><?= Yii::t('UabonusModule.base', 'Партнери') ?></a></li>
    <li class="nav-item"><a class="nav-link <?= str_contains($c, 'reward') ? 'active' : '' ?>" href="<?= Url::to(['rewards']) ?>"><?= Yii::t('UabonusModule.base', 'Винагороди') ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $c === 'transactions' ? 'active' : '' ?>" href="<?= Url::to(['transactions']) ?>"><?= Yii::t('UabonusModule.base', 'Транзакції') ?></a></li>
</ul>
