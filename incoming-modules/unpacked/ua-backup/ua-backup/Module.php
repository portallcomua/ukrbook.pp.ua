<?php
namespace humhub\modules\uabackup;
use yii\helpers\Url;
class Module extends \humhub\components\Module
{
    public function getConfigUrl()
    {
        return Url::to(['/ua-backup/admin/index']);
    }
}
