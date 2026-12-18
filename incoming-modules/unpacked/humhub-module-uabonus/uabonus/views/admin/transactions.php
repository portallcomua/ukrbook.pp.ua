<?php use yii\helpers\Html; use yii\helpers\Url; use yii\widgets\LinkPager; ?>
<div class="panel panel-default"><div class="panel-body">
  <?= $this->render('_nav') ?>

  <h5><?= Yii::t('UabonusModule.base', 'Ручне коригування балансу') ?></h5>
  <?= Html::beginForm(Url::to(['adjust']), 'post', ['class' => 'row g-2', 'style' => 'display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;']) ?>
    <?= Html::input('number', 'user_id', null, ['class' => 'form-control', 'placeholder' => Yii::t('UabonusModule.base', 'ID користувача'), 'style' => 'max-width:160px', 'required' => true]) ?>
    <?= Html::input('number', 'amount', null, ['class' => 'form-control', 'step' => '0.01', 'placeholder' => Yii::t('UabonusModule.base', 'Сума (+/-)'), 'style' => 'max-width:160px', 'required' => true]) ?>
    <?= Html::input('text', 'note', null, ['class' => 'form-control', 'placeholder' => Yii::t('UabonusModule.base', 'Коментар'), 'style' => 'max-width:280px']) ?>
    <?= Html::submitButton(Yii::t('UabonusModule.base', 'Застосувати'), ['class' => 'btn btn-primary']) ?>
  <?= Html::endForm() ?>

  <table class="table">
    <thead><tr>
      <th>#</th>
      <th><?= Yii::t('UabonusModule.base', 'Користувач') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Джерело') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Українська, %') ?></th>
      <th class="text-end"><?= Yii::t('UabonusModule.base', 'Сума') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Дата') ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($provider->getModels() as $t): ?>
      <tr>
        <td><?= $t->id ?></td>
        <td><?= Html::encode($t->user->displayName ?? ('#' . $t->user_id)) ?></td>
        <td><?= Html::encode($t->getSourceLabel()) ?></td>
        <td><?= $t->ua_ratio !== null ? (int)$t->ua_ratio . '%' : '—' ?></td>
        <td class="text-end"><?= Yii::$app->formatter->asDecimal($t->amount, 2) ?></td>
        <td><?= Yii::$app->formatter->asDatetime($t->created_at) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= LinkPager::widget(['pagination' => $provider->pagination]) ?>
</div></div>
