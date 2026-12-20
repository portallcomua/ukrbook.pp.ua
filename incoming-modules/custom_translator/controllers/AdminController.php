<?php

namespace humhub\modules\custom_translator\controllers;

use Yii;
use yii\web\Response;
use humhub\modules\admin\components\Controller;

class AdminController extends Controller
{
    public $targetLang = 'uk';

    private function getOverrideDir()
    {
        $dir = Yii::getAlias('@app/config/messages/' . $this->targetLang);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Не вдалося створити каталог українського перекладу.');
        }

        return $dir;
    }

    private function scanAllCategories()
    {
        $categories = [];

        $coreEn = Yii::getAlias('@humhub/messages/en');
        if (is_dir($coreEn)) {
            foreach (glob($coreEn . '/*.php') as $file) {
                $category = basename($file, '.php');
                $categories[$category][] = [
                    'en' => $file,
                    'sys_uk' => Yii::getAlias("@humhub/messages/{$this->targetLang}/{$category}.php"),
                ];
            }
        }

        $modulesDir = Yii::getAlias('@app/modules');
        if (is_dir($modulesDir)) {
            foreach (scandir($modulesDir) as $module) {
                if ($module === '.' || $module === '..' || $module === 'custom_translator') {
                    continue;
                }

                $moduleEn = $modulesDir . '/' . $module . '/messages/en';
                if (!is_dir($moduleEn)) {
                    continue;
                }

                foreach (glob($moduleEn . '/*.php') as $file) {
                    $category = basename($file, '.php');
                    $categories[$category][] = [
                        'en' => $file,
                        'sys_uk' => $modulesDir . '/' . $module . '/messages/' . $this->targetLang . '/' . $category . '.php',
                    ];
                }
            }
        }

        ksort($categories);
        return $categories;
    }

    private function getCategoryStrings($category, $allCategories)
    {
        $english = [];
        $systemUkrainian = [];

        foreach ($allCategories[$category] ?? [] as $paths) {
            if (is_file($paths['en'])) {
                $data = require $paths['en'];
                if (is_array($data)) {
                    $english = array_merge($english, $data);
                }
            }

            if (is_file($paths['sys_uk'])) {
                $data = require $paths['sys_uk'];
                if (is_array($data)) {
                    $systemUkrainian = array_merge($systemUkrainian, $data);
                }
            }
        }

        $overrideFile = $this->getOverrideDir() . '/' . $category . '.php';
        $custom = is_file($overrideFile) ? require $overrideFile : [];
        if (!is_array($custom)) {
            $custom = [];
        }

        $result = [];
        foreach ($english as $key => $value) {
            $stringKey = is_int($key) ? $value : $key;
            $source = ($value !== '' && !is_int($key)) ? $value : $stringKey;

            $result[$stringKey] = [
                'source' => $source,
                'sys_uk' => $systemUkrainian[$stringKey] ?? '',
                'custom' => $custom[$stringKey] ?? '',
            ];
        }

        return $result;
    }

    public function actionIndex()
    {
        $categories = $this->scanAllCategories();
        $categoryList = array_keys($categories);
        $selectedCategory = Yii::$app->request->get(
            'category',
            in_array('base', $categoryList, true) ? 'base' : ($categoryList[0] ?? '')
        );
        if (!in_array($selectedCategory, $categoryList, true)) {
            $selectedCategory = $categoryList[0] ?? '';
        }

        $search = trim((string) Yii::$app->request->get('search', ''));
        $items = $selectedCategory ? $this->getCategoryStrings($selectedCategory, $categories) : [];

        if ($search !== '') {
            $needle = mb_strtolower($search);
            foreach ($items as $key => $row) {
                $haystack = mb_strtolower($key . ' ' . $row['source'] . ' ' . $row['sys_uk'] . ' ' . $row['custom']);
                if (mb_strpos($haystack, $needle) === false) {
                    unset($items[$key]);
                }
            }
        }

        return $this->render('index', [
            'categoryList' => $categoryList,
            'selectedCategory' => $selectedCategory,
            'items' => $items,
            'totalCount' => count($items),
            'search' => $search,
        ]);
    }

    public function actionSaveString()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $category = (string) Yii::$app->request->post('category', '');
        $key = (string) Yii::$app->request->post('key', '');
        $value = (string) Yii::$app->request->post('value', '');

        if ($category === '' || basename($category) !== $category || !preg_match('/^[A-Za-z0-9_-]+$/', $category) || $key === '') {
            return ['success' => false, 'error' => 'Некоректні дані перекладу.'];
        }

        $file = $this->getOverrideDir() . '/' . $category . '.php';
        $data = is_file($file) ? require $file : [];
        if (!is_array($data)) {
            $data = [];
        }

        if ($value === '') {
            unset($data[$key]);
        } else {
            $data[$key] = $value;
        }

        $content = "<?php\nreturn " . var_export($data, true) . ";\n";
        if (file_put_contents($file, $content, LOCK_EX) === false) {
            return ['success' => false, 'error' => 'Не вдалося записати файл перекладу.'];
        }

        Yii::$app->cache->flush();
        return ['success' => true];
    }

    public function actionAutoTranslate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $text = trim((string) Yii::$app->request->post('text', ''));
        if ($text === '') {
            return ['success' => false, 'error' => 'Немає тексту для перекладу.'];
        }

        if (strlen($text) > 15000) {
            return ['success' => false, 'error' => 'Текст завеликий для одного запиту Google Translate.'];
        }

        // Keep HumHub/Yii placeholders unchanged during translation.
        $placeholders = [];
        $protectedText = preg_replace_callback(
            '/(\{[a-zA-Z0-9_]+\}|%[sd])/',
            function ($match) use (&$placeholders) {
                $token = '[[VAR_' . count($placeholders) . ']]';
                $placeholders[$token] = $match[0];
                return $token;
            },
            $text
        );

        $translated = $this->translateViaGoogle($protectedText);
        if ($translated === false) {
            return ['success' => false, 'error' => 'Google Translate зараз недоступний. Спробуйте пізніше.'];
        }

        foreach ($placeholders as $token => $original) {
            $translated = str_ireplace($token, $original, $translated);
        }

        return ['success' => true, 'translation' => trim($translated)];
    }

    private function translateViaGoogle($text)
    {
        if (!function_exists('curl_init')) {
            Yii::error('PHP cURL extension is not available.', 'custom_translator');
            return false;
        }

        $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl='
            . rawurlencode($this->targetLang) . '&dt=t&q=' . rawurlencode($text);

        $curl = curl_init($url);
        if ($curl === false) {
            return false;
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; HumHubGoogleTranslator/1.0)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            Yii::warning('Google Translate request failed: ' . $curlError . ' (HTTP ' . $httpCode . ')', 'custom_translator');
            return false;
        }

        $json = json_decode($response, true);
        if (!isset($json[0]) || !is_array($json[0])) {
            Yii::warning('Google Translate returned an unexpected response.', 'custom_translator');
            return false;
        }

        $translation = '';
        foreach ($json[0] as $part) {
            if (isset($part[0]) && is_string($part[0])) {
                $translation .= $part[0];
            }
        }

        return $translation !== '' ? $translation : false;
    }
}
