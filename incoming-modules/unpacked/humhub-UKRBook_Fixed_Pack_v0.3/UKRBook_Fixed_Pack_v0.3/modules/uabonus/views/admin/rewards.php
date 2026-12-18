<?php use yii\helpers\Html; use yii\helpers\Url; ?>
<div class="panel panel-default"><div class="panel-body">
  <?= $this->render('_nav') ?>
  <a class="btn btn-primary" href="<?= Url::to(['edit-reward']) ?>"><?= Yii::t('UabonusModule.base', 'Додати винагороду') ?></a>
  <table class="table" style="margin-top:16px;">
    <thead><tr>
      <th><?= Yii::t('UabonusModule.base', 'Назва винагороди') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Тип') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Партнер') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Ціна в бонусах') ?></th>
      <th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($rewards as $r): ?>
      <tr>
        <td><?= Html::encode($r->title) ?></td>
        <td><?= Html::encode($r->getTypeLabel()) ?></td>
        <td><?= Html::encode($r->partner->title ?? '—') ?></td>
        <td><?= Yii::$app->formatter->asDecimal($r->cost, 2) ?></td>
        <td class="text-end">
          <a class="btn btn-sm btn-default" href="<?= Url::to(['edit-reward', 'id' => $r->id]) ?>"><?= Yii::t('UabonusModule.base', 'Редагувати') ?></a>
          <?= Html::beginForm(Url::to(['delete-reward', 'id' => $r->id]), 'post', ['style' => 'display:inline']) ?>
            <?= Html::submitButton(Yii::t('UabonusModule.base', 'Видалити'), ['class' => 'btn btn-sm btn-danger']) ?>
          <?= Html::endForm() ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div>
