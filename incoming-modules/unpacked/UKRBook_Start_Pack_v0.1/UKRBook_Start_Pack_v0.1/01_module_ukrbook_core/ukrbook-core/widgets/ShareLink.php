<?php

namespace ukrbook\modules\core\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Url;

class ShareLink extends Widget
{
    public $object;

    public function run()
    {
        $url = $this->resolveUrl();
        if (!$url) {
            return '';
        }

        return $this->render('@ukrbook-core/views/share/link', [
            'url' => $url,
            'title' => Yii::t('UkrbookCoreModule.base', 'Share'),
        ]);
    }

    private function resolveUrl(): ?string
    {
        try {
            if (method_exists($this->object, 'getUrl')) {
                $url = $this->object->getUrl();
                if ($url) {
                    return Url::to($url, true);
                }
            }

            if (isset($this->object->content) && $this->object->content && method_exists($this->object->content, 'getUrl')) {
                $url = $this->object->content->getUrl();
                if ($url) {
                    return Url::to($url, true);
                }
            }
        } catch (\Throwable $e) {
            Yii::error($e, 'ukrbook-core');
        }

        return null;
    }
}
