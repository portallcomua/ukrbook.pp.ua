<?php use humhub\widgets\Button; use yii\bootstrap5\ActiveForm; ?>
<div class="panel panel-default"><div class="panel-body">
  <?= $this->render('_nav') ?>
  <h4><?= $model->isNewRecord ? Yii::t('UabonusModule.base', 'Новий партнер') : Yii::t('UabonusModule.base', 'Редагування партнера') ?></h4>
  <?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'title') ?>
    <?= $form->field($model, 'website') ?>
    <?= $form->field($model, 'contact') ?>
    <?= $form->field($model, 'description')->textarea(['rows' => 4]) ?>
    <?= $form->field($model, 'status')->checkbox() ?>
    <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Зберегти</button>
  <?php ActiveForm::end(); ?>
</div></div>
