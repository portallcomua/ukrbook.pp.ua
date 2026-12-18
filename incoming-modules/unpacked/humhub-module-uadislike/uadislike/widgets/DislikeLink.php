<?php
namespace humhub\modules\uadislike\widgets;

use humhub\components\Widget;
use humhub\modules\uadislike\models\Dislike;

class DislikeLink extends Widget
{
    public $object;

    public function run()
    {
        $model = get_class($this->object);
        $id = (int)$this->object->getPrimaryKey();
        return $this->render('dislikeLink', [
            'objectModel' => $model,
            'objectId' => $id,
            'count' => Dislike::countFor($model, $id),
            'disliked' => Dislike::isDislikedByCurrentUser($model, $id),
        ]);
    }
}
