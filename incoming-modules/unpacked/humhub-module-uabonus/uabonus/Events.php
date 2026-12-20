<?php
namespace humhub\modules\uabonus;

use Yii;
use humhub\modules\uabonus\components\BonusService;
use humhub\modules\ui\menu\MenuLink;

class Events
{
    /** Нарахування за пост/статтю тощо. */
    public static function onContentCreated($event)
    {
        $record = $event->sender;
        try {
            // У HumHub 1.19 автор зберігається в пов'язаному Content.
            $content = $record->content ?? null;
            $userId = $content->created_by ?? $record->created_by ?? null;
            if (!$userId) {
                $userId = $content->createdBy->id ?? null;
            }
            if (!$userId) {
                Yii::warning('uabonus: пропущено допис без визначеного автора (' . get_class($record) . ', ID ' . ($record->id ?? 'n/a') . ').', 'uabonus');
                return;
            }

            // getContentDescription() у HumHub Post повертає ЛИШЕ title,
            // якщо заголовок заданий. Тому для дописів аналізуємо саме message
            // разом із title, а description використовуємо як запасний варіант
            // для інших типів контенту.
            $title = trim((string)($record->title ?? ''));
            $message = trim((string)($record->message ?? ''));
            if ($message !== '') {
                $text = trim($title . "\n" . $message);
            } elseif (method_exists($record, 'getContentDescription')) {
                $text = trim((string)$record->getContentDescription());
            } else {
                $text = $title;
            }

            if ($text === '') {
                Yii::info('uabonus: пропущено порожній текст допису (' . get_class($record) . ', ID ' . ($record->id ?? 'n/a') . ').', 'uabonus');
                return;
            }

            BonusService::awardForText((int)$userId, $text, 'post', $record->id ?? null, get_class($record));
        } catch (\Throwable $e) {
            Yii::error('uabonus onContentCreated: ' . $e->getMessage(), 'uabonus');
        }
    }

    /** Нарахування за коментар (+ бал автору за отриманий лайк). */
    public static function onContentAddonCreated($event)
    {
        $addon = $event->sender;
        try {
            $class = get_class($addon);
            if (str_contains($class, 'comment\\models\\Comment')) {
                BonusService::awardForText((int)$addon->created_by, (string)$addon->message, 'comment', $addon->id, $class);
                return;
            }
            if (str_contains($class, 'like\\models\\Like')) {
                $cfg = BonusService::settings();
                if ($cfg['pointsPerLikeReceived'] > 0) {
                    $target = $addon->getSource();
                    $authorId = $target->content->created_by ?? null;
                    if ($authorId && (int)$authorId !== (int)$addon->created_by) {
                        BonusService::credit((int)$authorId, $cfg['pointsPerLikeReceived'], 'like_received', [
                            'object_id' => $addon->id,
                            'object_model' => $class,
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            Yii::error('uabonus onContentAddonCreated: ' . $e->getMessage(), 'uabonus');
        }
    }

    public static function onTopMenuInit($event)
    {
        try {
            if (Yii::$app->user->isGuest) {
                return;
            }

            $controller = Yii::$app->controller;
            $module = $controller ? $controller->module : null;

            $event->sender->addEntry(new MenuLink([
                'id' => 'uabonus-wallet',
                'label' => Yii::t('UabonusModule.base', 'Бонуси'),
                'icon' => 'coins',
                'url' => ['/uabonus/wallet/index'],
                'sortOrder' => 400,
                'isActive' => $module && $module->id === 'uabonus',
            ]));
        } catch (\Throwable $e) {
            Yii::error('uabonus onTopMenuInit: ' . $e->getMessage(), 'uabonus');
        }
    }
}
