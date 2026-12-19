<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'UA Backup';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="panel panel-default">
    <div class="panel-heading"><strong>UA Backup</strong></div>
    <div class="panel-body">
        <p>Створює ZIP-копію бази даних і файлів HumHub: конфігурації, модулів, завантажень та тем.</p>
        <p class="text-muted">Архіви зберігаються в protected/runtime/ua-backup і не доступні напряму з браузера.</p>
        <?= Html::beginForm(Url::to(['/ua-backup/admin/create']), 'post') ?>
            <?= Html::submitButton('<i class="fa fa-database"></i> Створити резервну копію', [
                'class' => 'btn btn-primary',
                'data-confirm' => 'Створити резервну копію зараз? Процес може тривати декілька хвилин.',
                'encode' => false,
            ]) ?>
        <?= Html::endForm() ?>
        <hr>
        <h4>Резервні копії</h4>
        <?php if (empty($backups)): ?>
            <div class="alert alert-info">Резервних копій поки немає.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Файл</th><th>Дата</th><th>Розмір</th><th>Дії</th></tr></thead>
                    <tbody>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><?= Html::encode($backup['name']) ?></td>
                            <td><?= Yii::$app->formatter->asDatetime($backup['created']) ?></td>
                            <td><?= Yii::$app->formatter->asShortSize($backup['size']) ?></td>
                            <td>
                                <?= Html::a('<i class="fa fa-download"></i> Завантажити', ['/ua-backup/admin/download', 'file' => $backup['name']], ['class' => 'btn btn-sm btn-success', 'encode' => false]) ?>
                                <?= Html::beginForm(['/ua-backup/admin/delete', 'file' => $backup['name']], 'post', ['style' => 'display:inline']) ?>
                                <?= Html::submitButton('<i class="fa fa-trash"></i>', ['class' => 'btn btn-sm btn-danger', 'title' => 'Видалити', 'data-confirm' => 'Видалити цю копію?', 'encode' => false]) ?>
                                <?= Html::endForm() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="alert alert-warning">
            <strong>Відновлення:</strong> у версії 1.0.0 автоматичне відновлення ще не ввімкнене. Спочатку перевіримо створення й цілісність архіву на тестовому сайті, потім додамо відновлення з додатковим підтвердженням. Зберігай копію поза сервером.
        </div>
    </div>
</div>
