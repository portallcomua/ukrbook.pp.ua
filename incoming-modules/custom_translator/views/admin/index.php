<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $categoryList array */
/* @var $selectedCategory string */
/* @var $items array */
/* @var $totalCount int */
/* @var $search string */
?>

<div class="panel panel-default">
    <div class="panel-heading">
        <strong>Google Translate — українська локалізація</strong>
    </div>

    <div class="panel-body">
        <form method="get" action="<?= Url::to(['index']) ?>" class="row" style="margin-bottom:15px;">
            <input type="hidden" name="r" value="custom_translator/admin/index">

            <div class="col-sm-4">
                <label for="translator-category">Розділ</label>
                <select id="translator-category" name="category" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($categoryList as $category): ?>
                        <option value="<?= Html::encode($category) ?>" <?= $category === $selectedCategory ? 'selected' : '' ?>>
                            <?= Html::encode($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-sm-8">
                <label for="translator-search">Пошук фрази</label>
                <div class="input-group">
                    <input id="translator-search" type="text" name="search" class="form-control"
                           value="<?= Html::encode($search) ?>" placeholder="Введіть слово або фразу">
                    <span class="input-group-btn">
                        <button class="btn btn-default" type="submit">Знайти</button>
                    </span>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th style="width:42%;">Оригінал</th>
                        <th style="width:43%;">Український переклад</th>
                        <th style="width:15%;">Дія</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Фраз не знайдено.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $key => $row): ?>
                            <?php $displayValue = $row['custom'] !== '' ? $row['custom'] : $row['sys_uk']; ?>
                            <tr class="translator-row" data-key="<?= Html::encode($key) ?>"
                                data-source="<?= Html::encode($row['source']) ?>">
                                <td style="word-break:break-word;">
                                    <strong><?= Html::encode($row['source']) ?></strong>
                                    <?php if ($row['sys_uk'] !== ''): ?>
                                        <div class="text-muted small" style="margin-top:5px;">
                                            Поточний системний переклад: <?= Html::encode($row['sys_uk']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <textarea class="form-control translator-value" rows="2"
                                              placeholder="Український переклад"><?= Html::encode($displayValue) ?></textarea>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-sm btn-block btn-google">
                                        Google
                                    </button>
                                    <button type="button" class="btn btn-success btn-sm btn-block btn-save" style="margin-top:6px;">
                                        Зберегти
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script <?= Html::nonce() ?>>
$(function () {
    var category = <?= json_encode($selectedCategory) ?>;
    var saveUrl = <?= json_encode(Url::to(['save-string'])) ?>;
    var translateUrl = <?= json_encode(Url::to(['auto-translate'])) ?>;

    $(document).on('click', '.btn-google', function () {
        var button = $(this);
        var row = button.closest('.translator-row');
        var source = row.attr('data-source');
        var field = row.find('.translator-value');

        button.prop('disabled', true).text('Переклад...');
        $.post(translateUrl, {text: source}, function (response) {
            if (response && response.success) {
                field.val(response.translation);
            } else {
                humhub.modules.ui.status.error((response && response.error) || 'Помилка Google Translate.');
            }
        }, 'json').fail(function () {
            humhub.modules.ui.status.error('Не вдалося з’єднатися з Google Translate.');
        }).always(function () {
            button.prop('disabled', false).text('Google');
        });
    });

    $(document).on('click', '.btn-save', function () {
        var button = $(this);
        var row = button.closest('.translator-row');

        button.prop('disabled', true);
        $.post(saveUrl, {
            category: category,
            key: row.attr('data-key'),
            value: row.find('.translator-value').val()
        }, function (response) {
            if (response && response.success) {
                row.addClass('success');
                humhub.modules.ui.status.success('Переклад збережено.');
            } else {
                humhub.modules.ui.status.error((response && response.error) || 'Помилка збереження.');
            }
        }, 'json').fail(function () {
            humhub.modules.ui.status.error('Не вдалося зберегти переклад.');
        }).always(function () {
            button.prop('disabled', false);
        });
    });
});
</script>
