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
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function scanAllCategories()
    {
        $categories = [];

        // 1. Ядро HumHub
        $coreEn = Yii::getAlias('@humhub/messages/en');
        if (is_dir($coreEn)) {
            foreach (glob($coreEn . '/*.php') as $file) {
                $cat = basename($file, '.php');
                $categories[$cat][] = [
                    'en' => $file,
                    'sys_uk' => Yii::getAlias("@humhub/messages/{$this->targetLang}/{$cat}.php"),
                ];
            }
        }

        // 2. Встановлені модулі
        $modulesDir = Yii::getAlias('@app/modules');
        if (is_dir($modulesDir)) {
            foreach (scandir($modulesDir) as $mod) {
                if ($mod === '.' || $mod === '..' || $mod === 'custom_translator') {
                    continue;
                }
                $modEn = "{$modulesDir}/{$mod}/messages/en";
                if (is_dir($modEn)) {
                    foreach (glob($modEn . '/*.php') as $file) {
                        $cat = basename($file, '.php');
                        $categories[$cat][] = [
                            'en' => $file,
                            'sys_uk' => "{$modulesDir}/{$mod}/messages/{$this->targetLang}/{$cat}.php",
                        ];
                    }
                }
            }
        }

        ksort($categories);
        return $categories;
    }

    private function getCategoryStrings($category, $allCategories)
    {
        $enStrings = [];
        $sysUkStrings = [];

        if (isset($allCategories[$category])) {
            foreach ($allCategories[$category] as $paths) {
                if (file_exists($paths['en'])) {
                    $data = require $paths['en'];
                    if (is_array($data)) {
                        $enStrings = array_merge($enStrings, $data);
                    }
                }
                if (file_exists($paths['sys_uk'])) {
                    $data = require $paths['sys_uk'];
                    if (is_array($data)) {
                        $sysUkStrings = array_merge($sysUkStrings, $data);
                    }
                }
            }
        }

        $overrideFile = $this->getOverrideDir() . '/' . $category . '.php';
        $customStrings = file_exists($overrideFile) ? (require $overrideFile) : [];
        if (!is_array($customStrings)) {
            $customStrings = [];
        }

        $result = [];
        // Якщо у файлі EN масив числовий, беремо значення як ключ (стандарт Yii2/HumHub)
        foreach ($enStrings as $k => $v) {
            $key = is_int($k) ? $v : $k;
            $sourceText = ($v !== '' && !is_int($k)) ? $v : $key;

            $result[$key] = [
                'source' => $sourceText,
                'sys_uk' => $sysUkStrings[$key] ?? '',
                'custom' => $customStrings[$key] ?? '',
            ];
        }

        return $result;
    }

    public function actionIndex()
    {
        $allCategories = $this->scanAllCategories();
        $categoryList = array_keys($allCategories);

        $selectedCategory = Yii::$app->request->get('category', in_array('base', $categoryList) ? 'base' : ($categoryList[0] ?? ''));
        $search = trim(Yii::$app->request->get('search', ''));
        $filter = Yii::$app->request->get('filter', 'all'); // all, untranslated, custom

        $items = $selectedCategory ? $this->getCategoryStrings($selectedCategory, $allCategories) : [];

        $filtered = [];
        foreach ($items as $key => $row) {
            $currentVal = $row['custom'] !== '' ? $row['custom'] : $row['sys_uk'];

            if ($filter === 'untranslated' && $currentVal !== '') {
                continue;
            }
            if ($filter === 'custom' && $row['custom'] === '') {
                continue;
            }
            if ($search !== '') {
                $haystack = mb_strtolower($key . ' ' . $row['source'] . ' ' . $row['sys_uk'] . ' ' . $row['custom']);
                if (mb_strpos($haystack, mb_strtolower($search)) === false) {
                    continue;
                }
            }

            $filtered[$key] = $row;
        }

        $module = $this->module;
        $aiProvider = $module->settings->get('aiProvider', 'google');
        $openRouterKey = $module->settings->get('openRouterKey', '');
        $openRouterModel = $module->settings->get('openRouterModel', 'google/gemini-2.0-flash-exp:free');

        return $this->render('index', [
            'categoryList' => $categoryList,
            'selectedCategory' => $selectedCategory,
            'items' => $filtered,
            'totalCount' => count($items),
            'search' => $search,
            'filter' => $filter,
            'aiProvider' => $aiProvider,
            'openRouterKey' => $openRouterKey,
            'openRouterModel' => $openRouterModel,
        ]);
    }

    public function actionSaveSettings()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $module = $this->module;
        $module->settings->set('aiProvider', Yii::$app->request->post('aiProvider', 'google'));
        $module->settings->set('openRouterKey', trim(Yii::$app->request->post('openRouterKey', '')));
        $module->settings->set('openRouterModel', trim(Yii::$app->request->post('openRouterModel', 'google/gemini-2.0-flash-exp:free')));

        return ['success' => true];
    }

    public function actionSaveString()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $category = basename(Yii::$app->request->post('category', ''));
        $key = Yii::$app->request->post('key', '');
        $value = Yii::$app->request->post('value', '');

        if ($category === '' || $key === '') {
            return ['success' => false, 'error' => 'Некоректні дані'];
        }

        $file = $this->getOverrideDir() . '/' . $category . '.php';
        $data = file_exists($file) ? (require $file) : [];
        if (!is_array($data)) {
            $data = [];
        }

        if ($value === '') {
            unset($data[$key]);
        } else {
            $data[$key] = $value;
        }

        $content = "<?php\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($file, $content);

        Yii::$app->cache->flush();

        return ['success' => true];
    }

    public function actionAutoTranslate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $text = Yii::$app->request->post('text', '');
        $provider = Yii::$app->request->post('provider', 'google');

        if ($text === '') {
            return ['success' => false, 'error' => 'Порожній текст'];
        }

        // Захист змінних вигляду {displayName}, {0}, %s
        $placeholders = [];
        $protectedText = preg_replace_callback('/(\{[a-zA-Z0-9_]+\}|%[sd])/', function ($m) use (&$placeholders) {
            $token = '[[VAR_' . count($placeholders) . ']]';
            $placeholders[$token] = $m[0];
            return $token;
        }, $text);

        if ($provider === 'openrouter') {
            $translated = $this->translateViaOpenRouter($protectedText);
        } else {
            $translated = $this->translateViaGoogle($protectedText);
        }

        if ($translated === false) {
            return ['success' => false, 'error' => 'Помилка запиту до сервісу перекладу. Перевірте ключ API або з’єднання.'];
        }

        // Відновлення змінних
        foreach ($placeholders as $token => $originalVar) {
            $translated = str_ireplace($token, $originalVar, $translated);
        }

        return ['success' => true, 'translation' => trim($translated)];
    }

    private function translateViaGoogle($text)
    {
        $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=' . rawurlencode($this->targetLang) . '&dt=t&q=' . rawurlencode($text);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300 || !$response) {
            return false;
        }

        $json = json_decode($response, true);
        if (!isset($json[0]) || !is_array($json[0])) {
            return false;
        }

        $out = '';
        foreach ($json[0] as $part) {
            if (isset($part[0])) {
                $out .= $part[0];
            }
        }
        return $out;
    }

    private function translateViaOpenRouter($text)
    {
        $apiKey = $this->module->settings->get('openRouterKey', '');
        $model = $this->module->settings->get('openRouterModel', 'google/gemini-2.0-flash-exp:free');

        if ($apiKey === '') {
            return false;
        }

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Ти професійний локалізатор інтерфейсу соцмережі HumHub українською мовою. Перекладай "Space" як "Простір", "Stream" як "Стрічка". Зберігай маркери типу [[VAR_0]] без жодних змін. Відповідай ТІЛЬКИ перекладеним текстом без лапок і пояснень.'
                ],
                [
                    'role' => 'user',
                    'content' => $text
                ]
],
'temperature' => 0.2
];
$ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
curl_setopt_array($ch, [
CURLOPT_RETURNTRANSFER => true,
CURLOPT_POST => true,
CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 30,
CURLOPT_HTTPHEADER => [
'Authorization: Bearer ' . $apiKey,
'Content-Type: application/json',
'HTTP-Referer: ' . Yii::$app->request->hostInfo,
'X-Title: HumHub Custom Translator',
],
CURLOPT_POSTFIELDS => json_encode($payload)
]);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($code < 200 || $code >= 300 || !$response) {
return false;
}
$json = json_decode($response, true);
return $json['choices'][0]['message']['content'] ?? false;
}
public function actionExport()
{
$dir = $this->getOverrideDir();
$exportData = [
'humhub_version' => Yii::$app->version,
'lang' => $this->targetLang,
'exported_at' => date('Y-m-d H:i:s'),
'categories' => []
];
foreach (glob($dir . '/*.php') as $file) {
$cat = basename($file, '.php');
$data = require $file;
if (is_array($data) && !empty($data)) {
$exportData['categories'][$cat] = $data;
}
}
$json = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
return Yii::$app->response->sendContentAsFile($json, 'humhub-uk-translation-' . date('Y-m-d') . '.json', [
'mimeType' => 'application/json'
]);
}
public function actionImport()
{
if (Yii::$app->request->isPost && isset($_FILES['import_file'])) {
$tmpName = $_FILES['import_file']['tmp_name'];
if (is_uploaded_file($tmpName)) {
$content = file_get_contents($tmpName);
$json = json_decode($content, true);
if (isset($json['categories']) && is_array($json['categories'])) {
$dir = $this->getOverrideDir();
foreach ($json['categories'] as $cat => $strings) {
$safeCat = basename($cat);
if (!is_array($strings)) {
continue;
}
$file = $dir . '/' . $safeCat . '.php';
$existing = file_exists($file) ? (require $file) : [];
if (!is_array($existing)) {
$existing = [];
}
$merged = array_merge($existing, $strings);
file_put_contents($file, "<?php\nreturn " . var_export($merged, true) . ";\n");
}
Yii::$app->cache->flush();
Yii::$app->session->setFlash('data-saved', 'Переклад успішно імпортовано!');
} else {
Yii::$app->session->setFlash('error', 'Невірний формат JSON-файлу.');
}
}
}
return $this->redirect(['index']);
}
}