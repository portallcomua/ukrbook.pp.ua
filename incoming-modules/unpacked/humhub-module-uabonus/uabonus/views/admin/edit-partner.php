<?php use yii\\bootstrap5\\ActiveForm; use yii\\helpers\\Html; ?>
<div class="panel panel-default"><div class="panel-body">
  <?= $this->render('_nav') ?>
  <h4><?= $model->isNewRecord ? Yii::t('UabonusModule.base', 'Новий партнер') : Yii::t('UabonusModule.base', 'Редагування партнера') ?></h4>
  <?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'title') ?>
    <?= $form->field($model, 'website') ?>
    <?= $form->field($model, 'contact') ?>
    <?= $form->field($model, 'description')->textarea(['rows' => 4]) ?>
    <?= $form->field($model, 'status')->checkbox() ?>
    <?= Html::submitButton(Yii::t('UabonusModule.base', 'Зберегти'), ['class' => 'btn btn-primary']) ?>
  <?php ActiveForm::end(); ?>
</div></div>
