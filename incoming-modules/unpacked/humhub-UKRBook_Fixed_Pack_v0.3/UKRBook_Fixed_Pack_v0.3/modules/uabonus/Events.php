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
            $user = $record->content->createdBy ?? null;
            if ($user === null) return;
            $text = method_exists($record, 'getContentDescription')
                ? (string)$record->getContentDescription()
                : (string)($record->message ?? '');
            if ($text === '') return;
            BonusService::awardForText($user->id, $text, 'post', $record->id, get_class($record));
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
        } catch (\\Throwable $e) {
            Yii::error('uabonus onTopMenuInit: ' . $e->getMessage(), 'uabonus');
        }
    }}
