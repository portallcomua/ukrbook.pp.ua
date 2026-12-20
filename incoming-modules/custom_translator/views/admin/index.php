<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $categoryList array */
/* @var $selectedCategory string */
/* @var $items array */
/* @var $totalCount int */
/* @var $search string */
/* @var $filter string */
/* @var $aiProvider string */
/* @var $openRouterKey string */
/* @var $openRouterModel string */
?>

<div class="panel panel-default">
    <div class="panel-heading">
        <strong>Локалізація HumHub (Українська мова)</strong>
        <div class="pull-right">
            <a href="<?= Url::to(['export']) ?>" class="btn btn-xs btn-default">
                <i class="fa fa-download"></i> Експорт у JSON
            </a>
            <button type="button" class="btn btn-xs btn-default" onclick="$('#import-box').toggle();">
                <i class="fa fa-upload"></i> Імпорт із JSON
            </button>
        </div>
    </div>

    <div class="panel-body">

        <!-- Блок імпорту -->
        <div id="import-box" class="well well-sm" style="display:none; margin-bottom:15px;">
            <?= Html::beginForm(['import'], 'post', ['enctype' => 'multipart/form-data', 'class' => 'form-inline']) ?>
                <div class="form-group">
                    <label>Оберіть файл перекладу (.json): </label>
                    <input type="file" name="import_file" accept=".json" required class="form-control input-sm">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Завантажити та об’єднати</button>
            <?= Html::endForm() ?>
        </div>

        <!-- Налаштування перекладача -->
        <div class="well well-sm" style="background:#f9f9f9;">
            <div class="row">
                <div class="col-md-3">
                    <label style="font-size:12px;">Джерело автоперекладу:</label>
                    <select id="ai-provider" class="form-control input-sm">
                        <option value="google" <?= $aiProvider === 'google' ? 'selected' : '' ?>>Google Translate (безкоштовно, без ключа)</option>
                        <option value="openrouter" <?= $aiProvider === 'openrouter' ? 'selected' : '' ?>>OpenRouter AI (потрібен ключ)</option>
                    </select>
                </div>
                <div class="col-md-4 openrouter-fields" style="<?= $aiProvider === 'openrouter' ? '' : 'display:none;' ?>">
                    <label style="font-size:12px;">OpenRouter API Key:</label>
                    <input type="password" id="openrouter-key" class="form-control input-sm" value="<?= Html::encode($openRouterKey) ?>" placeholder="sk-or-v1-...">
                </div>
                <div class="col-md-3 openrouter-fields" style="<?= $aiProvider === 'openrouter' ? '' : 'display:none;' ?>">
                    <label style="font-size:12px;">Модель OpenRouter:</label>
                    <input type="text" id="openrouter-model" class="form-control input-sm" value="<?= Html::encode($openRouterModel) ?>">
                </div>
                <div class="col-md-2" style="padding-top:22px;">
                    <button type="button" id="btn-save-settings" class="btn btn-sm btn-info btn-block">Зберегти налаштування</button>
                </div>
            </div>
        </div>

        <!-- Фільтри категорій та пошук -->
        <form method="get" action="<?= Url::to(['index']) ?>" class="row" style="margin-bottom:15px;">
            <input type="hidden" name="r" value="custom_translator/admin/index">
            <div class="col-md-3">
                <label style="font-size:12px;">Файл / Модуль (<?= count($categoryList) ?>):</label>
                <select name="category" class="form-control input-sm" onchange="this.form.submit()">
                    <?php foreach ($categoryList as $cat): ?>
                        <option value="<?= Html::encode($cat) ?>" <?= $cat === $selectedCategory ? 'selected' : '' ?>>
                            <?= Html::encode($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label style="font-size:12px;">Статус фраз:</label>
                <select name="filter" class="form-control input-sm" onchange="this.form.submit()">
                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Усі фрази</option>
                    <option value="untranslated" <?= $filter === 'untranslated' ? 'selected' : '' ?>>Тільки неперекладені</option>
                    <option value="custom" <?= $filter === 'custom' ? 'selected' : '' ?>>Змінені вручну</option>
                </select>
            </div>
            <div class="col-md-4">
                <label style="font-size:12px;">Пошук слова або фрази:</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" value="<?= Html::encode($search) ?>" placeholder="Введіть текст...">
                    <span class="input-group-btn">
                        <button class="btn btn-default" type="submit"><i class="fa fa-search"></i></button>
                    </span>
                </div>
            </div>
            <div class="col-md-2" style="padding-top:22px;">
                <button type="button" id="btn-translate-all" class="btn btn-sm btn-warning btn-block" title="Перекласти порожні рядки на сторінці">
                    <i class="fa fa-magic"></i> Перекласти порожні
                </button>
            </div>
        </form>

        <p class="text-muted" style="font-size:12px;">
            Показано: <strong><?= count($items) ?></strong> із <strong><?= $totalCount ?></strong> фраз у категорії <code><?= Html::encode($selectedCategory) ?></code>.
            <em>Підказка: <code>base</code>, <code>PostModule</code>, <code>SpaceModule</code>, <code>UserModule</code>, <code>ContentModule</code> — це основний фронтенд.</em>
        </p>

        <!-- Таблиця перекладу -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover" style="font-size:13px;">
                <thead>
                    <tr class="active">
                        <th style="width:42%;">Оригінал (EN) та системний переклад</th>
                        <th style="width:43%;">Ваш переклад (UK)</th>
                        <th style="width:15%;">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Нічого не знайдено за вибраними фільтрами.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $key => $row): ?>
                            <?php
                                $displayValue = $row['custom'] !== '' ? $row['custom'] : $row['sys_uk'];
                                $isCustom = $row['custom'] !== '';
                            ?>
                            <tr class="trans-row <?= $isCustom ? 'success' : '' ?>" data-key="<?= Html::encode($key) ?>" data-source="<?= Html::encode($row['source']) ?>">
                                <td>
                                    <div style="font-weight:600; color:#222; word-break:break-word;"><?= Html::encode($row['source']) ?></div>
                                    <?php if ($row['sys_uk'] !== ''): ?>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;">
                                            <strong>Стандартний переклад:</strong> <?= Html::encode($row['sys_uk']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-danger" style="font-size:11px; margin-top:4px;">Не перекладено в системі</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <textarea class="form-control input-sm trans-input" rows="2" placeholder="Введіть український варіант..."><?= Html::encode($displayValue) ?></textarea>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-xs btn-default btn-block btn-auto-trans" style="margin-bottom:5px;">
                                        <i class="fa fa-language"></i> Перекласти
                                    </button>
                                    <button type="button" class="btn btn-xs btn-success btn-block btn-save-trans">
                                        <i class="fa fa-check"></i> Зберегти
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
$(function() {
    var category = <?= json_encode($selectedCategory) ?>;
    var saveUrl = <?= json_encode(Url::to(['save-string'])) ?>;
    var transUrl = <?= json_encode(Url::to(['auto-translate'])) ?>;
    var settingsUrl = <?= json_encode(Url::to(['save-settings'])) ?>;

    $('#ai-provider').on('change', function() {
        if ($(this).val() === 'openrouter') {
            $('.openrouter-fields').show();
        } else {
            $('.openrouter-fields').hide();
        }
    });

    $('#btn-save-settings').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(settingsUrl, {
            aiProvider: $('#ai-provider').val(),
            openRouterKey: $('#openrouter-key').val(),
            openRouterModel: $('#openrouter-model').val()
        }, function(res) {
            btn.prop('disabled', false);
			if (res.success) {
humhub.modules.ui.status.success('Налаштування перекладача збережено');
}
});
});
// Збереження одного рядка
$(document).on('click', '.btn-save-trans', function() {
var btn = $(this);
var row = btn.closest('tr');
var key = row.data('key');
var val = row.find('.trans-input').val();
btn.prop('disabled', true);
$.post(saveUrl, {
category: category,
key: key,
value: val
}, function(res) {
btn.prop('disabled', false);
if (res.success) {
row.addClass('success');
humhub.modules.ui.status.success('Збережено');
} else {
humhub.modules.ui.status.error(res.error || 'Помилка збереження');
}
});
});
// Автопереклад одного рядка
function translateRow(row, callback) {
var btn = row.find('.btn-auto-trans');
var source = row.data('source');
var input = row.find('.trans-input');
btn.prop('disabled', true).html('');
$.post(transUrl, {
text: source,
provider: $('#ai-provider').val()
}, function(res) {
btn.prop('disabled', false).html(' Перекласти');
if (res.success) {
input.val(res.translation);
} else {
humhub.modules.ui.status.error(res.error || 'Помилка автоперекладу');
}
if (callback) callback();
}).fail(function() {
btn.prop('disabled', false).html(' Перекласти');
if (callback) callback();
});
}
$(document).on('click', '.btn-auto-trans', function() {
translateRow($(this).closest('tr'));
});
// Пакетний переклад усіх порожніх полів на екрані по черзі
$('#btn-translate-all').on('click', function() {
var emptyRows = [];
$('.trans-row').each(function() {
if ($.trim($(this).find('.trans-input').val()) === '') {
emptyRows.push($(this));
}
});
if (emptyRows.length === 0) {
humhub.modules.ui.status.info('На сторінці немає порожніх полів');
return;
}
var btn = $(this);
btn.prop('disabled', true);
var idx = 0;
function next() {
if (idx >= emptyRows.length) {
btn.prop('disabled', false);
humhub.modules.ui.status.success('Автопереклад порожніх полів завершено');
return;
}
translateRow(emptyRows[idx], function() {
idx++;
setTimeout(next, 400);
});
}
next();
});
});