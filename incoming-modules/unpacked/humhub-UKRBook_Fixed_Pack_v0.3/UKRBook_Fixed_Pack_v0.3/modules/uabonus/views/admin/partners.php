<?php use yii\helpers\Html; use yii\helpers\Url; ?>
<div class="panel panel-default"><div class="panel-body">
  <?= $this->render('_nav') ?>
  <a class="btn btn-primary" href="<?= Url::to(['edit-partner']) ?>"><?= Yii::t('UabonusModule.base', 'Додати партнера') ?></a>
  <table class="table" style="margin-top:16px;">
    <thead><tr>
      <th><?= Yii::t('UabonusModule.base', 'Назва магазину / фірми') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Сайт') ?></th>
      <th><?= Yii::t('UabonusModule.base', 'Активний') ?></th>
      <th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($partners as $p): ?>
      <tr>
        <td><?= Html::encode($p->title) ?></td>
        <td><?= Html::encode((string)$p->website) ?></td>
        <td><?= $p->status ? '✓' : '—' ?></td>
        <td class="text-end">
          <a class="btn btn-sm btn-default" href="<?= Url::to(['edit-partner', 'id' => $p->id]) ?>"><?= Yii::t('UabonusModule.base', 'Редагувати') ?></a>
          <?= Html::beginForm(Url::to(['delete-partner', 'id' => $p->id]), 'post', ['style' => 'display:inline']) ?>
            <?= Html::submitButton(Yii::t('UabonusModule.base', 'Видалити'), ['class' => 'btn btn-sm btn-danger', 'data-confirm' => Yii::t('UabonusModule.base', 'Видалити партнера?')]) ?>
          <?= Html::endForm() ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div>
