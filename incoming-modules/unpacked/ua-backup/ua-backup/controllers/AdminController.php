<?php
namespace humhub\\modules\\uabackup\\controllers;

use Yii;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use humhub\\components\\Controller;
use yii\\web\\NotFoundHttpException;
use yii\\web\\ForbiddenHttpException;
use yii\\web\\Response;

class AdminController extends Controller
{
    private const GITHUB_RAW = 'https://raw.githubusercontent.com/portallcomua/ukrbook.pp.ua/main/incoming-modules/unpacked/ua-backup/ua-backup/';
    private const REMOTE_FILES = [
        'module.json',
        'Module.php',
        'config.php',
        'Events.php',
        'README.md',
        'controllers/AdminController.php',
        'views/admin/index.php',
    ];

    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->isAdmin()) {
            throw new ForbiddenHttpException('Administrator access required.');
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        return $this->render('index', ['backups' => $this->getBackups()]);
    }

    public function actionProgress()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $path = $this->progressFile();
        if (!is_file($path)) {
            return ['percent' => 0, 'message' => 'Waiting...', 'done' => false];
        }
        $data = json_decode((string)file_get_contents($path), true);
        return is_array($data) ? $data : ['percent' => 0, 'message' => 'Preparing...', 'done' => false];
    }

    public function actionCreate()
    {
        $this->forcePostRequest();
        $isAjax = Yii::$app->request->isAjax;
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        if (function_exists('session_write_close')) {
            @session_write_close();
        }
        $this->writeProgress(1, 'Preparing backup...', false);

        try {
            if (!class_exists(ZipArchive::class)) {
                throw new \\RuntimeException('PHP ZipArchive extension is not enabled.');
            }
            $dir = $this->backupDir();
            if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
                throw new \\RuntimeException('Cannot create the backup directory.');
            }
            @file_put_contents($dir . DIRECTORY_SEPARATOR . 'index.html', '');
            @file_put_contents($dir . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\\nDeny from all\\n");
            $stamp = date('Y-m-d_H-i-s');
            $archive = $dir . DIRECTORY_SEPARATOR . 'ua-backup-' . $stamp . '.zip';
            $sqlFile = Yii::getAlias('@runtime') . DIRECTORY_SEPARATOR . 'ua-backup-db-' . $stamp . '.sql';
            $zip = new ZipArchive();

            $this->writeProgress(5, 'Exporting database...', false);
            $this->dumpDatabase($sqlFile, function ($percent, $message) {
                $this->writeProgress($percent, $message, false);
            });

            if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new \\RuntimeException('Cannot create the ZIP archive.');
            }
            $zip->addFile($sqlFile, 'database/database.sql');

            $root = Yii::getAlias('@webroot');
            $included = ['protected/config', 'protected/modules', 'uploads', 'themes'];
            $allFiles = [];
            foreach ($included as $relative) {
                $source = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (!is_dir($source)) continue;
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $file) {
                    if ($file->isFile() && $file->isReadable()) $allFiles[] = $file->getPathname();
                }
            }

            $total = max(1, count($allFiles));
            $count = 0;
            foreach ($allFiles as $fullPath) {
                $local = str_replace(DIRECTORY_SEPARATOR, '/', substr($fullPath, strlen($root) + 1));
                if ($zip->addFile($fullPath, $local)) $count++;
                if ($count % 10 === 0 || $count === $total) {
                    $percent = 30 + (int)floor(65 * $count / $total);
                    $this->writeProgress($percent, 'Adding files: ' . $count . ' / ' . $total, false);
                }
            }

            $zip->addFromString('backup-manifest.json', json_encode([
                'product' => 'UA Backup',
                'version' => '1.1.0',
                'created_at' => date(DATE_ATOM),
                'humhub_version' => Yii::$app->version,
                'included' => $included,
                'database' => 'database/database.sql',
                'file_count' => $count,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if (!$zip->close()) throw new \\RuntimeException('Could not finalize the ZIP archive.');
            @unlink($sqlFile);
            $this->writeProgress(100, 'Backup completed successfully.', true);
            if ($isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                return ['success' => true, 'message' => 'Backup created: ' . basename($archive)];
            }
            Yii::$app->session->setFlash('success', 'Backup created: ' . basename($archive));
        } catch (\\Throwable $e) {
            if (isset($zip) && $zip instanceof ZipArchive) @$zip->close();
            if (isset($archive) && is_file($archive)) @unlink($archive);
            if (isset($sqlFile) && is_file($sqlFile)) @unlink($sqlFile);
            Yii::error('UA Backup: ' . $e->getMessage(), 'ua-backup');
            $this->writeProgress(100, 'Backup failed: ' . $e->getMessage(), true, true);
            if ($isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                return ['success' => false, 'message' => $e->getMessage()];
            }
            Yii::$app->session->setFlash('error', 'Backup failed: ' . $e->getMessage());
        }
        return $this->redirect(['index']);
    }

    public function actionUpdateInfo()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        try {
            $remote = $this->fetchRemote('module.json');
            $meta = json_decode($remote, true);
            if (!is_array($meta) || ($meta['id'] ?? '') !== 'ua-backup' || empty($meta['version'])) {
                throw new \\RuntimeException('GitHub returned invalid module metadata.');
            }
            $local = $this->localVersion();
            return [
                'success' => true,
                'current' => $local,
                'latest' => (string)$meta['version'],
                'update_available' => version_compare((string)$meta['version'], $local, '>'),
                'source' => 'GitHub main branch',
            ];
        } catch (\\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function actionUpdate()
    {
        $this->forcePostRequest();
        Yii::$app->response->format = Response::FORMAT_JSON;
        $moduleDir = dirname(__DIR__);
        $backupDir = Yii::getAlias('@runtime') . DIRECTORY_SEPARATOR . 'ua-backup-updater-' . date('YmdHis');
        $saved = [];
        try {
            $meta = json_decode($this->fetchRemote('module.json'), true);
            if (!is_array($meta) || ($meta['id'] ?? '') !== 'ua-backup' || empty($meta['version'])) {
                throw new \\RuntimeException('Invalid update metadata from GitHub.');
            }
            if (!version_compare((string)$meta['version'], $this->localVersion(), '>')) {
                return ['success' => true, 'message' => 'UA Backup is already up to date.', 'version' => $this->localVersion()];
            }
            if (!is_dir($backupDir) && !@mkdir($backupDir, 0700, true)) {
                throw new \\RuntimeException('Cannot create a temporary update backup.');
            }
            foreach (self::REMOTE_FILES as $relative) {
                $target = $moduleDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $parent = dirname($target);
                if (!is_dir($parent) && !@mkdir($parent, 0755, true)) {
                    throw new \\RuntimeException('Cannot create module directory: ' . dirname($relative));
                }
                if (is_file($target)) {
                    $backup = $backupDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    if (!is_dir(dirname($backup))) @mkdir(dirname($backup), 0700, true);
                    if (!@copy($target, $backup)) throw new \\RuntimeException('Cannot back up ' . $relative);
                    $saved[$relative] = $backup;
                }
                $content = $this->fetchRemote($relative);
                $tmp = $target . '.ua-update-tmp';
                if (file_put_contents($tmp, $content, LOCK_EX) === false || !@rename($tmp, $target)) {
                    @unlink($tmp);
                    throw new \\RuntimeException('Cannot write updated file: ' . $relative);
                }
            }
            return ['success' => true, 'message' => 'UA Backup updated successfully. Flush HumHub cache if the new version is not shown.', 'version' => (string)$meta['version']];
        } catch (\\Throwable $e) {
            foreach ($saved as $relative => $backup) {
                $target = $moduleDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                @copy($backup, $target);
            }
            Yii::error('UA Backup updater: ' . $e->getMessage(), 'ua-backup');
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function fetchRemote($file)
    {
        if (!in_array($file, self::REMOTE_FILES, true)) {
            throw new \\RuntimeException('Update file is not allowed.');
        }
        $context = stream_context_create([
            'http' => [
                'timeout' => 20,
                'follow_location' => 0,
                'header' => "User-Agent: UA-Backup-HumHub-Module/1.1\\r\\nAccept: text/plain\\r\\n",
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $content = @file_get_contents(self::GITHUB_RAW . $file, false, $context);
        if ($content === false || $content === '') {
            throw new \\RuntimeException('Could not download ' . $file . ' from GitHub. Check outbound HTTPS access.');
        }
        return $content;
    }

    private function localVersion()
    {
        $meta = json_decode((string)@file_get_contents(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'module.json'), true);
        return is_array($meta) && !empty($meta['version']) ? (string)$meta['version'] : '0.0.0';
    }

    public function actionDownload($file)
    {
        $path = $this->safeBackupPath($file);
        if (!is_file($path)) throw new NotFoundHttpException();
        return Yii::$app->response->sendFile($path, basename($path), ['inline' => false]);
    }

    public function actionDelete($file)
    {
        $this->forcePostRequest();
        $path = $this->safeBackupPath($file);
        if (is_file($path) && @unlink($path)) {
            Yii::$app->session->setFlash('success', 'Backup deleted.');
        } else {
            Yii::$app->session->setFlash('error', 'Could not delete the backup file.');
        }
        return $this->redirect(['index']);
    }

    private function backupDir()
    {
        return Yii::getAlias('@runtime') . DIRECTORY_SEPARATOR . 'ua-backup';
    }

    private function progressFile()
    {
        return $this->backupDir() . DIRECTORY_SEPARATOR . 'progress.json';
    }

    private function writeProgress($percent, $message, $done, $error = false)
    {
        $dir = $this->backupDir();
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($this->progressFile(), json_encode([
            'percent' => max(0, min(100, (int)$percent)),
            'message' => (string)$message,
            'done' => (bool)$done,
            'error' => (bool)$error,
        ]), LOCK_EX);
    }

    private function safeBackupPath($file)
    {
        $file = (string)$file;
        if (!preg_match('/^ua-backup-[0-9_-]+\\.zip$/', $file)) throw new NotFoundHttpException();
        return $this->backupDir() . DIRECTORY_SEPARATOR . $file;
    }

    private function getBackups()
    {
        $items = [];
        $dir = $this->backupDir();
        if (!is_dir($dir)) return $items;
        foreach (glob($dir . DIRECTORY_SEPARATOR . 'ua-backup-*.zip') ?: [] as $path) {
            if (is_file($path)) $items[] = ['name' => basename($path), 'size' => filesize($path), 'created' => filemtime($path)];
        }
        usort($items, function ($a, $b) { return $b['created'] <=> $a['created']; });
        return $items;
    }

    private function dumpDatabase($target, $progressCallback)
    {
        $db = Yii::$app->db;
        $pdo = $db->getMasterPdo();
        $handle = fopen($target, 'wb');
        if (!$handle) throw new \\RuntimeException('Cannot create SQL export file.');
        $q = chr(96);
        try {
            fwrite($handle, "-- UA Backup SQL export\\nSET NAMES utf8mb4;\\nSET FOREIGN_KEY_CHECKS=0;\\n");
            $tables = $db->createCommand('SHOW TABLES')->queryColumn();
            $total = max(1, count($tables));
            $done = 0;
            foreach ($tables as $table) {
                $quoted = $q . str_replace($q, $q . $q, $table) . $q;
                $create = $db->createCommand('SHOW CREATE TABLE ' . $quoted)->queryOne();
                if ($create && isset($create['Create Table'])) {
                    fwrite($handle, "\\nDROP TABLE IF EXISTS " . $quoted . ";\\n" . $create['Create Table'] . ";\\n");
                    $reader = $db->createCommand('SELECT * FROM ' . $quoted)->query();
                    foreach ($reader as $row) {
                        $columns = [];
                        $values = [];
                        foreach ($row as $column => $value) {
                            $columns[] = $q . str_replace($q, $q . $q, $column) . $q;
                            if ($value === null) $values[] = 'NULL';
                            elseif (is_int($value) || is_float($value)) $values[] = (string)$value;
                            else $values[] = $pdo->quote((string)$value);
                        }
                        fwrite($handle, 'INSERT INTO ' . $quoted . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\\n");
                    }
                    $reader->close();
                }
                $done++;
                $progressCallback(5 + (int)floor(25 * $done / $total), 'Exporting database tables: ' . $done . ' / ' . $total);
            }
            fwrite($handle, "\\nSET FOREIGN_KEY_CHECKS=1;\\n");
        } finally {
            fclose($handle);
        }
    }
}
