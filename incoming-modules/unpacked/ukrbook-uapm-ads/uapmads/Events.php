<?php
namespace humhub\modules\uapmads;

use Yii;
use humhub\components\View;
use humhub\modules\uapmads\assets\UapmAdsAsset;

class Events
{
    public static function onViewBeginPage($event): void
    {
        try {
            $view = $event->sender;
            if (!$view instanceof View) {
                return;
            }

            $controller = Yii::$app->controller;
            if ($controller && $controller->module && $controller->module->id === 'admin') {
                return;
            }

            $module = Yii::$app->getModule('uapmads');
            if ($module === null) {
                return;
            }

            $projectSlug = trim((string)($module->params['projectSlug'] ?? 'ukrbook'));
            $endpoint = trim((string)($module->params['endpoint'] ?? 'https://uaserver.pp.ua/wp-json/uapm/v1/ad/'));

            if (!preg_match('/^[a-z0-9-]+$/', $projectSlug) || !preg_match('~^https://[a-z0-9.-]+/wp-json/uapm/v1/ad/$~i', $endpoint)) {
                Yii::error('uapmads: invalid project slug or API endpoint configuration.', 'uapmads');
                return;
            }

            $view->registerJsVar('UKRBOOK_UAPM_ADS', [
                'project' => $projectSlug,
                'endpoint' => $endpoint,
            ], View::POS_BEGIN);

            UapmAdsAsset::register($view);
        } catch (\Throwable $e) {
            Yii::error('uapmads: ' . $e->getMessage(), 'uapmads');
        }
    }
}
