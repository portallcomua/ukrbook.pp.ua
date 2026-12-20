<?php
use yii\\bootstrap5\\ActiveForm;
use yii\\helpers\\ArrayHelper;
use yii\\helpers\\Html;
use humhub\\modules\\uabonus\\models\\BonusReward;
?>
<div class="panel panel-default"><div class="panel-body">
  <?= $this->render('_nav') ?>
  <h4><?= $model->isNewRecord ? Yii::t('UabonusModule.base', 'Нова винагорода') : Yii::t('UabonusModule.base', 'Редагування винагороди') ?></h4>
  <?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'title') ?>
    <?= $form->field($model, 'description')->textarea(['rows' => 3]) ?>
    <?= $form->field($model, 'cost') ?>
    <?= $form->field($model, 'type')->dropDownList([
        BonusReward::TYPE_INTERNAL => Yii::t('UabonusModule.base', 'Внутрішня винагорода'),
        BonusReward::TYPE_PROMO => Yii::t('UabonusModule.base', 'Промокод партнера'),
    ]) ?>
    <?= $form->field($model, 'partner_id')->dropDownList(
        ArrayHelper::map($partners, 'id', 'title'),
        ['prompt' => Yii::t('UabonusModule.base', '— без партнера —')]
    ) ?>
    <?= $form->field($model, 'promo_codes')->textarea(['rows' => 6])->hint(Yii::t('UabonusModule.base', 'Кожен код з нового рядка. Видається по одному при обміні.')) ?>
    <?= $form->field($model, 'stock') ?>
    <?= $form->field($model, 'image_url') ?>
    <?= $form->field($model, 'status')->checkbox() ?>
    <?= Html::submitButton(Yii::t('UabonusModule.base', 'Зберегти'), ['class' => 'btn btn-primary']) ?>
  <?php ActiveForm::end(); ?>
</div></div>
