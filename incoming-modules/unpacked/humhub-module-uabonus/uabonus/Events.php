<?php
namespace humhub\modules\uabonus;
use Yii;
use yii\helpers\Url;
use humhub\modules\uabonus\components\BonusService;
class Events
{
    public static function onContentCreated($event)
    {
        $record=$event->sender;
        try {
            $user=$record->content->createdBy ?? $record->createdBy ?? null;
            $userId=(int)($user->id ?? $record->created_by ?? 0);
            if (!$userId) return;
            $text=method_exists($record,'getContentDescription')?(string)$record->getContentDescription():(string)($record->message ?? '');
            if (trim(strip_tags($text))==='') return;
            BonusService::awardForText($userId,$text,'post',(int)$record->id,get_class($record));
        } catch (\Throwable $e) {
            Yii::error('uabonus onContentCreated: '.$e->getMessage(),'uabonus');
        }
    }
    public static function onContentAddonCreated($event)
    {
        $addon=$event->sender;
        try {
            if (is_a($addon,\humhub\modules\comment\models\Comment::class)) {
                $userId=(int)($addon->created_by ?? $addon->createdBy->id ?? 0);
                $text=(string)($addon->message ?? '');
                if ($userId && trim(strip_tags($text))!=='') BonusService::awardForText($userId,$text,'comment',(int)$addon->id,get_class($addon));
                return;
            }
            if (!is_a($addon,\humhub\modules\like\models\Like::class)) return;
            $cfg=BonusService::settings();
            if (($cfg['pointsPerLikeReceived'] ?? 0)<=0) return;
            $likerId=(int)($addon->created_by ?? $addon->createdBy->id ?? 0);
            if (!$likerId || !method_exists($addon,'getContentOwnerObject')) return;
            // HumHub 1.19.6 exposes the liked object through getContentOwnerObject().
            $target=$addon->getContentOwnerObject();
            if (!$target) return;
            $authorId=(int)($target->created_by ?? $target->createdBy->id ?? 0);
            $targetId=(int)($target->id ?? 0);
            if (!$authorId || !$targetId || $authorId===$likerId) return;
            // Ключ складається з цілі та автора лайка: зняття/повторне натискання не дасть дубль.
            BonusService::credit($authorId,(float)$cfg['pointsPerLikeReceived'],'like_received',[
                'object_id'=>$targetId,
                'object_model'=>get_class($target).':liker:'.$likerId,
                'note'=>'Отриманий лайк',
            ]);
        } catch (\Throwable $e) {
            Yii::error('uabonus onContentAddonCreated: '.$e->getMessage(),'uabonus');
        }
    }
    public static function onTopMenuInit($event)
    {
        if (Yii::$app->user->isGuest) return;
        $event->sender->addItem([
            'label'=>Yii::t('UabonusModule.base','Бонуси'),
            'icon'=>'<i class="fa fa-coins"></i>',
            'url'=>Url::to(['/uabonus/wallet/index']),
            'sortOrder'=>400,
            'isActive'=>Yii::$app->controller->module && Yii::$app->controller->module->id==='uabonus',
        ]);
    }
}
