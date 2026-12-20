<?php
use yii\bootstrap5\ActiveForm;
?>
<div class="panel panel-default">
  <div class="panel-heading"><?= Yii::t('UabonusModule.base', 'Мовні бонуси — налаштування') ?></div>
  <div class="panel-body">
    <?= $this->render('_nav') ?>
    <p class="text-muted"><?= Yii::t('UabonusModule.base', 'Тут ви задаєте, скільки балів отримує користувач за україномовний контент і які діють ліміти.') ?></p>
    <?php $form = ActiveForm::begin(); ?>
        <?= $form->field($model, 'pointsPerPost') ?>
        <?= $form->field($model, 'pointsPerComment') ?>
        <?= $form->field($model, 'pointsPerLikeReceived') ?>
        <hr>
        <?= $form->field($model, 'minUaRatio')->hint(Yii::t('UabonusModule.base', 'Нижче цього відсотка бали не нараховуються.')) ?>
        <?= $form->field($model, 'proportional')->checkbox() ?>
        <?= $form->field($model, 'minChars') ?>
        <hr>
        <?= $form->field($model, 'dailyLimit') ?>
        <?= $form->field($model, 'monthlyLimit') ?>
        <hr>
        <?= $form->field($model, 'currencyName') ?>
        <?= $form->field($model, 'pointsPerUah') ?>
        <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Зберегти</button>
    <?php ActiveForm::end(); ?>
  </div>
</div>
