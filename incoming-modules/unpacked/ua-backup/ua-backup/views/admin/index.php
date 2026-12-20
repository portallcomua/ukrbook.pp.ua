<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'UA Backup';
$this->params['breadcrumbs'][] = $this->title;
$csrfName = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->getCsrfToken();
?>
<div class="panel panel-default">
    <div class="panel-heading"><strong>UA Backup</strong> <span class="text-muted">v<?= Html::encode($version) ?></span></div>
    <div class="panel-body">
        <p>UA Backup creates a downloadable ZIP archive containing your HumHub database and important files.</p>
        <ul>
            <li>Database: SQL export of all tables and records.</li>
            <li>Files: <code>protected/config</code>, <code>protected/modules</code>, <code>uploads</code> and <code>themes</code>.</li>
            <li>Storage: backups are saved in <code>protected/runtime/ua-backup</code>, outside the public web directory.</li>
        </ul>
        <p class="text-muted">Only administrators can create, download or delete backups. Keep a copy outside your server. Automatic restore is not included yet.</p>

        <div class="form-group">
            <button type="button" id="ua-backup-create" class="btn btn-primary"><i class="fa fa-database"></i> Create backup</button>
        </div>
        <div id="ua-backup-progress-wrap" style="display:none; margin:15px 0;">
            <div class="progress" style="margin-bottom:6px;">
                <div id="ua-backup-progress" class="progress-bar progress-bar-striped active" role="progressbar" style="width:0%">0%</div>
            </div>
            <div id="ua-backup-progress-message" class="text-muted" aria-live="polite">Preparing...</div>
            <button type="button" id="ua-backup-done" class="btn btn-success" style="display:none; margin-top:12px;">Done</button>
        </div>

        <hr>
        <h4>Backups</h4>
        <?php if (empty($backups)): ?>
            <div class="alert alert-info">No backups have been created yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>File</th><th>Date</th><th>Size</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><?= Html::encode($backup['name']) ?></td>
                            <td><?= Yii::$app->formatter->asDatetime($backup['created']) ?></td>
                            <td><?= Yii::$app->formatter->asShortSize($backup['size']) ?></td>
                            <td>
                                <?= Html::a('<i class="fa fa-download"></i> Download', ['/ua-backup/admin/download', 'file' => $backup['name']], ['class' => 'btn btn-sm btn-success', 'encode' => false]) ?>
                                <?= Html::beginForm(['/ua-backup/admin/delete', 'file' => $backup['name']], 'post', ['style' => 'display:inline']) ?>
                                <?= Html::submitButton('<i class="fa fa-trash"></i>', ['class' => 'btn btn-sm btn-danger', 'title' => 'Delete', 'data-confirm' => 'Delete this backup?', 'encode' => false]) ?>
                                <?= Html::endForm() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <hr>
        <h4>Module updates</h4>
        <p>Check GitHub for the latest committed version on the <code>main</code> branch. The updater downloads only the module files and keeps a temporary copy of the previous files for rollback if an update fails.</p>
        <button type="button" id="ua-backup-check-update" class="btn btn-default">Check for updates</button>
        <button type="button" id="ua-backup-install-update" class="btn btn-success" style="display:none;">Install update</button>
        <span id="ua-backup-update-status" class="text-muted" style="margin-left:8px;">Installed version: <?= Html::encode($version) ?></span>

        <div class="alert alert-info" style="margin-top:20px;">
            <strong>Installation:</strong> Download and extract the module ZIP on your server. Copy the <code>ua-backup</code> folder into <code>protected/modules/</code> so the final path is <code>protected/modules/ua-backup/Module.php</code>. Then open <strong>Administration → Modules</strong> and enable UA Backup. No database setup is required.
            <br><br>
            <strong>Updating:</strong> Use <em>Check for updates</em> and then <em>Install update</em>. The server must allow outbound HTTPS requests to GitHub and PHP must be able to write to the module directory. If the module is installed in a read-only directory, update it by copying the new folder over the old one.
        </div>
    </div>
</div>

<script>
(function () {
    var createButton = document.getElementById('ua-backup-create');
    var progressWrap = document.getElementById('ua-backup-progress-wrap');
    var progressBar = document.getElementById('ua-backup-progress');
    var progressMessage = document.getElementById('ua-backup-progress-message');
    var doneButton = document.getElementById('ua-backup-done');
    var checkButton = document.getElementById('ua-backup-check-update');
    var installButton = document.getElementById('ua-backup-install-update');
    var updateStatus = document.getElementById('ua-backup-update-status');
    var latestVersion = null;
    var csrfName = <?= json_encode($csrfName) ?>;
    var csrfToken = <?= json_encode($csrfToken) ?>;
    var createUrl = <?= json_encode(Url::to(['/ua-backup/admin/create'])) ?>;
    var progressUrl = <?= json_encode(Url::to(['/ua-backup/admin/progress'])) ?>;
    var updateInfoUrl = <?= json_encode(Url::to(['/ua-backup/admin/update-info'])) ?>;
    var updateUrl = <?= json_encode(Url::to(['/ua-backup/admin/update'])) ?>;

    function setProgress(data) {
        var percent = Math.max(0, Math.min(100, parseInt(data.percent || 0, 10)));
        progressBar.style.width = percent + '%';
        progressBar.textContent = percent + '%';
        progressMessage.textContent = data.message || 'Working...';
        if (data.done) {
            progressBar.classList.remove('active', 'progress-bar-striped');
            progressBar.classList.toggle('progress-bar-danger', !!data.error);
            progressBar.classList.toggle('progress-bar-success', !data.error);
            doneButton.style.display = 'inline-block';
            createButton.disabled = true;
        }
    }

    createButton.addEventListener('click', function () {
        if (!window.confirm('Create a new backup now? This may take several minutes.')) return;
        createButton.disabled = true;
        progressWrap.style.display = 'block';
        progressBar.classList.add('active');
        progressBar.classList.remove('progress-bar-danger', 'progress-bar-success');
        setProgress({percent: 1, message: 'Starting backup...', done: false});
        var poll = window.setInterval(function () {
            fetch(progressUrl, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(setProgress).catch(function () {});
        }, 1000);
        var body = new URLSearchParams();
        body.append(csrfName, csrfToken);
        fetch(createUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'},
            body: body.toString()
        }).then(function (r) { return r.json(); }).then(function (result) {
            window.clearInterval(poll);
            setProgress({percent: 100, message: result.message || 'Finished.', done: true, error: !result.success});
            if (!result.success) {
                progressMessage.textContent = result.message || 'Backup failed.';
            }
            doneButton.style.display = 'inline-block';
        }).catch(function () {
            window.clearInterval(poll);
            setProgress({percent: 100, message: 'The request failed. Check the server error log.', done: true, error: true});
            doneButton.style.display = 'inline-block';
        });
    });

    doneButton.addEventListener('click', function () {
        window.location.reload();
    });

    checkButton.addEventListener('click', function () {
        checkButton.disabled = true;
        updateStatus.textContent = 'Checking GitHub...';
        fetch(updateInfoUrl, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (data) {
            if (!data.success) throw new Error(data.message || 'Update check failed.');
            latestVersion = data.latest;
            updateStatus.textContent = data.update_available
                ? 'Update available: ' + data.current + ' → ' + data.latest
                : 'You are using the latest version (' + data.current + ').';
            installButton.style.display = data.update_available ? 'inline-block' : 'none';
        }).catch(function (error) {
            updateStatus.textContent = error.message;
        }).finally(function () {
            checkButton.disabled = false;
        });
    });

    installButton.addEventListener('click', function () {
        if (!latestVersion || !window.confirm('Install UA Backup ' + latestVersion + ' from GitHub? A temporary copy of current module files will be kept.')) return;
        installButton.disabled = true;
        updateStatus.textContent = 'Downloading and installing update...';
        var body = new URLSearchParams();
        body.append(csrfName, csrfToken);
        fetch(updateUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'},
            body: body.toString()
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (!data.success) throw new Error(data.message || 'Update failed.');
            updateStatus.textContent = data.message + ' Version: ' + data.version;
            window.setTimeout(function () { window.location.reload(); }, 1500);
        }).catch(function (error) {
            updateStatus.textContent = error.message;
            installButton.disabled = false;
        });
    });
})();
</script>
