<?php
namespace humhub\modules\uabackup\controllers;
use Yii;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use humhub\components\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
class AdminController extends Controller
{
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
    public function actionCreate()
    {
        $this->forcePostRequest();
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        if (!class_exists(ZipArchive::class)) {
            Yii::$app->session->setFlash('error', 'На сервері не увімкнено PHP ZipArchive.');
            return $this->redirect(['index']);
        }
        $dir = $this->backupDir();
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            Yii::$app->session->setFlash('error', 'Не вдалося створити директорію резервних копій.');
            return $this->redirect(['index']);
        }
        @file_put_contents($dir . DIRECTORY_SEPARATOR . 'index.html', '');
        @file_put_contents($dir . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\nDeny from all\n");
        $stamp = date('Y-m-d_H-i-s');
        $archive = $dir . DIRECTORY_SEPARATOR . 'ua-backup-' . $stamp . '.zip';
        $sqlFile = Yii::getAlias('@runtime') . DIRECTORY_SEPARATOR . 'ua-backup-db-' . $stamp . '.sql';
        $zip = new ZipArchive();
        try {
            $this->dumpDatabase($sqlFile);
            if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new \RuntimeException('Не вдалося створити ZIP-архів.');
            }
            $zip->addFile($sqlFile, 'database/database.sql');
            $root = Yii::getAlias('@webroot');
            $included = ['protected/config', 'protected/modules', 'uploads', 'themes'];
            $count = 0;
            foreach ($included as $relative) {
                $source = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (!is_dir($source)) continue;
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $file) {
                    if (!$file->isFile() || !$file->isReadable()) continue;
                    $fullPath = $file->getPathname();
                    $local = str_replace(DIRECTORY_SEPARATOR, '/', substr($fullPath, strlen($root) + 1));
                    if ($zip->addFile($fullPath, $local)) $count++;
                }
            }
            $zip->addFromString('backup-manifest.json', json_encode([
                'product' => 'UA Backup', 'version' => '1.0.0',
                'created_at' => date(DATE_ATOM), 'humhub_version' => Yii::$app->version,
                'included' => $included, 'database' => 'database/database.sql', 'file_count' => $count,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if (!$zip->close()) throw new \RuntimeException('Помилка завершення ZIP-архіву.');
            @unlink($sqlFile);
            Yii::$app->session->setFlash('success', 'Резервну копію створено: ' . basename($archive));
        } catch (\Throwable $e) {
            @$zip->close();
            @unlink($archive);
            @unlink($sqlFile);
            Yii::error('UA Backup: ' . $e->getMessage(), 'ua-backup');
            Yii::$app->session->setFlash('error', 'Не вдалося створити копію: ' . $e->getMessage());
        }
        return $this->redirect(['index']);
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
            Yii::$app->session->setFlash('success', 'Резервну копію видалено.');
        } else {
            Yii::$app->session->setFlash('error', 'Не вдалося видалити файл.');
        }
        return $this->redirect(['index']);
    }
    private function backupDir()
    {
        return Yii::getAlias('@runtime') . DIRECTORY_SEPARATOR . 'ua-backup';
    }
    private function safeBackupPath($file)
    {
        $file = (string)$file;
        if (!preg_match('/^ua-backup-[0-9_-]+\.zip$/', $file)) throw new NotFoundHttpException();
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
    private function dumpDatabase($target)
    {
        $db = Yii::$app->db;
        $pdo = $db->getMasterPdo();
        $handle = fopen($target, 'wb');
        if (!$handle) throw new \RuntimeException('Не вдалося створити SQL-файл.');
        $q = chr(96);
        try {
            fwrite($handle, "-- UA Backup SQL export\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            foreach ($db->createCommand('SHOW TABLES')->queryColumn() as $table) {
                $quoted = $q . str_replace($q, $q . $q, $table) . $q;
                $create = $db->createCommand('SHOW CREATE TABLE ' . $quoted)->queryOne();
                if (!$create || !isset($create['Create Table'])) continue;
                fwrite($handle, "\nDROP TABLE IF EXISTS " . $quoted . ";\n" . $create['Create Table'] . ";\n");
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
                    fwrite($handle, 'INSERT INTO ' . $quoted . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n");
                }
                $reader->close();
            }
            fwrite($handle, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }
}
