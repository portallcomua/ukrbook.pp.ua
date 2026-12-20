<?php

namespace ukrbook\modules\core;

use Yii;
use ukrbook\modules\core\assets\UkrbookAsset;
use ukrbook\modules\core\widgets\ShareLink;

class Events
{
    public static function onBeforeRequest(): void
    {
        if (Yii::$app->request->isConsoleRequest) {
            return;
        }

        try {
            // HumHub maps the short /dashboard URL to the dashboard controller.
            // Keep the root URL canonical; do not touch stream routes or POST requests.
            $request = Yii::$app->request;
            $path = trim($request->getPathInfo(), '/');
            if (in_array($path, ['dashboard', 'dashboard/dashboard'], true)
                && ($request->isGet || $request->isHead)
            ) {
                Yii::$app->response->redirect('/', 301)->send();
                Yii::$app->end();
                return;
            }

            UkrbookAsset::register(Yii::$app->view);
        } catch (\Throwable $e) {
            Yii::error($e, 'ukrbook-core');
        }
    }

    public static function onWallEntryLinks($event): void
    {
        try {
            if (Yii::$app->user->isGuest) {
                return;
            }

            $object = $event->sender->object ?? null;
            if ($object === null) {
                return;
            }

            $event->sender->addWidget(ShareLink::class, ['object' => $object]);
        } catch (\Throwable $e) {
            Yii::error($e, 'ukrbook-core');
        }
    }
}
