<?php

class m000000_000000_create_ms_user_table extends \yii\db\Migration
{
    public function safeUp()
    {
        $this->createTable('{{%ms_user}}', [
            'id' => $this->primaryKey(),
            'firstname' => $this->string(100)->notNull(),
            'lastname' => $this->string(100)->notNull(),
            'email' => $this->string(255)->notNull()->unique(),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ]);

        $this->createIndex('idx_ms_user_email', '{{%ms_user}}', 'email');
    }

    public function safeDown()
    {
        $this->dropTable('{{%ms_user}}');
    }
}