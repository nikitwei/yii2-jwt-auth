<?php

class m000000_000001_create_ms_login_table extends \yii\db\Migration
{
    public function safeUp()
    {
        $this->createTable('{{%ms_login}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'username' => $this->string(255)->notNull()->unique(),
            'password' => $this->string(255)->notNull(),
            'salt' => $this->string(255)->notNull(),
            'access_token' => $this->string(255)->null(),
            'token_expires_at' => $this->timestamp()->null(),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ]);

        $this->addForeignKey(
            'fk_ms_login_user_id',
            '{{%ms_login}}',
            'user_id',
            '{{%ms_user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createIndex('idx_ms_login_username', '{{%ms_login}}', 'username');
        $this->createIndex('idx_ms_login_access_token', '{{%ms_login}}', 'access_token');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_ms_login_user_id', '{{%ms_login}}');
        $this->dropTable('{{%ms_login}}');
    }
}