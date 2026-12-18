<?php
use humhub\components\Migration;

class m260101_000001_uadislike_init extends Migration
{
    public function safeUp()
    {
        $this->createTable('uadislike', [
            'id' => $this->primaryKey(),
            'object_model' => $this->string(255)->notNull(),
            'object_id' => $this->integer()->notNull(),
            'created_by' => $this->integer()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ]);
        $this->createIndex('idx_uadislike_object', 'uadislike', ['object_model', 'object_id']);
        $this->createIndex('uq_uadislike_user', 'uadislike', ['object_model', 'object_id', 'created_by'], true);
    }

    public function safeDown()
    {
        $this->dropTable('uadislike');
    }
}
