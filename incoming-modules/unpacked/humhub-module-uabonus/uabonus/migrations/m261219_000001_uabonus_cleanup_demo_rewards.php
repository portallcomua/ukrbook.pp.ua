<?php
use humhub\components\Migration;
/** Disable sample rewards whose promised effects were not implemented. */
class m261219_000001_uabonus_cleanup_demo_rewards extends Migration
{
    public function safeUp()
    {
        $this->update('uabonus_reward',['status'=>0],['title'=>['Бейдж «Мовний патріот»','Підняття допису у стрічці'],'type'=>'internal']);
    }
    public function safeDown()
    {
        // Intentionally irreversible: sample rewards must not be reactivated.
    }
}
