<?php
use humhub\components\Migration;

class m260101_000001_uabonus_init extends Migration
{
    public function safeUp()
    {
        $this->createTable('uabonus_wallet', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull()->unique(),
            'balance' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'lifetime_earned' => $this->decimal(12, 2)->notNull()->defaultValue(0),
        ]);

        $this->createTable('uabonus_transaction', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'balance_after' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'source' => $this->string(50)->notNull(),
            'ua_ratio' => $this->decimal(5, 2)->null(),
            'object_id' => $this->integer()->null(),
            'object_model' => $this->string(255)->null(),
            'note' => $this->string(255)->null(),
            'created_at' => $this->dateTime()->notNull(),
        ]);
        $this->createIndex('idx_uabonus_tx_user', 'uabonus_transaction', ['user_id', 'created_at']);

        $this->createTable('uabonus_partner', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'website' => $this->string(255)->null(),
            'contact' => $this->string(255)->null(),
            'description' => $this->text()->null(),
            'status' => $this->integer()->notNull()->defaultValue(1),
        ]);

        $this->createTable('uabonus_reward', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'description' => $this->text()->null(),
            'cost' => $this->decimal(12, 2)->notNull(),
            'type' => $this->string(20)->notNull()->defaultValue('internal'),
            'partner_id' => $this->integer()->null(),
            'stock' => $this->integer()->null(),
            'promo_codes' => $this->text()->null(),
            'image_url' => $this->string(255)->null(),
            'status' => $this->integer()->notNull()->defaultValue(1),
        ]);

        $this->createTable('uabonus_redemption', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'reward_id' => $this->integer()->notNull(),
            'cost' => $this->decimal(12, 2)->notNull(),
            'code' => $this->string(255)->null(),
            'status' => $this->string(20)->notNull()->defaultValue('issued'),
            'created_at' => $this->dateTime()->notNull(),
        ]);
        $this->createIndex('idx_uabonus_redemption_user', 'uabonus_redemption', ['user_id']);

        // Демонстраційні винагороди, щоб магазин не був порожнім
        $this->insert('uabonus_reward', ['title' => 'Бейдж «Мовний патріот»', 'description' => 'Позначка у профілі на 30 днів.', 'cost' => 100, 'type' => 'internal', 'status' => 1]);
        $this->insert('uabonus_reward', ['title' => 'Підняття допису у стрічці', 'description' => 'Ваш допис буде закріплено на 24 години.', 'cost' => 60, 'type' => 'internal', 'status' => 1]);
    }

    public function safeDown()
    {
        $this->dropTable('uabonus_redemption');
        $this->dropTable('uabonus_reward');
        $this->dropTable('uabonus_partner');
        $this->dropTable('uabonus_transaction');
        $this->dropTable('uabonus_wallet');
    }
}
