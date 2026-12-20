<?php
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
?>
<div class="panel panel-default">
  <div class="panel-heading"><?= Yii::t('UabonusModule.base', 'Мовні бонуси — налаштування') ?></div>
  <div class="panel-body">
    <?= $this->render('_nav') ?>
    <p class="text-muted"><?= Yii::t('UabonusModule.base', 'Бонуси нараховуються за кожен допис і коментар, що відповідає мовним критеріям. Денних і місячних лімітів немає.') ?></p>
    <?php $form = ActiveForm::begin(); ?>
        <?= $form->field($model, 'pointsPerPost') ?>
        <?= $form->field($model, 'pointsPerComment') ?>
        <?= $form->field($model, 'pointsPerLikeReceived') ?>
        <hr>
        <?= $form->field($model, 'minUaRatio')->hint(Yii::t('UabonusModule.base', 'Нижче цього відсотка бали не нараховуються.')) ?>
        <?= $form->field($model, 'proportional')->checkbox() ?>
        <?= $form->field($model, 'minChars') ?>
        <hr>
        <?= $form->field($model, 'currencyName') ?>
        <?= $form->field($model, 'pointsPerUah') ?>
        <?= Html::submitButton(Yii::t('UabonusModule.base', 'Зберегти'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
  </div>
</div>
