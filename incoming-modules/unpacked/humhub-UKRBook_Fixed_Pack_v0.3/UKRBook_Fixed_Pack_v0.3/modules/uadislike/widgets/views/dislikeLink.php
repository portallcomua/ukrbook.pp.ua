<?php
use yii\helpers\Url;
$uid = 'dislike-' . md5($objectModel . $objectId);
?>
<button type="button"
        id="<?= $uid ?>"
        class="ua-action-btn ua-dislike <?= $disliked ? 'active' : '' ?>"
        data-url="<?= Url::to(['/uadislike/dislike/toggle']) ?>"
        data-model="<?= \yii\helpers\Html::encode($objectModel) ?>"
        data-id="<?= (int)$objectId ?>">
    <i class="fa fa-thumbs-down"></i>
    <span class="ua-dislike-count"><?= $count > 0 ? $count : '' ?></span>
    <?= Yii::t('UadislikeModule.base', 'Не подобається') ?>
</button>
<script>
(function () {
    var btn = document.getElementById('<?= $uid ?>');
    if (!btn || btn.dataset.bound) return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', function () {
        var body = new FormData();
        body.append('objectModel', btn.dataset.model);
        body.append('objectId', btn.dataset.id);
        body.append(yii.getCsrfParam(), yii.getCsrfToken());
        fetch(btn.dataset.url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.success) return;
                btn.classList.toggle('active', d.disliked);
                btn.querySelector('.ua-dislike-count').textContent = d.count > 0 ? d.count : '';
            });
    });
})();
</script>
