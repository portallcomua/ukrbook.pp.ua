<?php
use yii\\helpers\\Html;
use humhub\\modules\\ui\\form\\widgets\\ActiveForm;
use portallcomua\\ukrbookGoogleLogin\\models\\ConfigureForm;
/* @var $model ConfigureForm */
?>
<div class="container-fluid">
    <div class="panel panel-default">
        <div class="panel-heading"><strong>UKRBook Google Login</strong> — налаштування</div>
        <div class="panel-body">
            <p>Створи OAuth Client у Google Cloud Console та додай адресу нижче до Authorized redirect URIs.</p>
            <p><a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Відкрити Google Cloud Credentials</a></p>
            <?php $form = ActiveForm::begin(['id' => 'ukrbook-google-login-form']); ?>
            <?= $form->field($model, 'enabled')->checkbox(); ?>
            <?= $form->field($model, 'clientId')->textInput(['autocomplete' => 'off']); ?>
            <?= $form->field($model, 'clientSecret')->passwordInput([
                'autocomplete' => 'new-password',
                'value' => '',
                'placeholder' => $model->existingClientSecret !== '' ? 'Збережено — залиш порожнім, щоб не змінювати' : '',
            ]); ?>
            <?= $form->field($model, 'redirectUri')->textInput(['readonly' => true]); ?>
            <p class="help-block">Client Secret зберігається в налаштуваннях HumHub. Не публікуй його та не надсилай у повідомленнях.</p>
            <?= Html::submitButton('Зберегти налаштування', ['class' => 'btn btn-primary']); ?>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
