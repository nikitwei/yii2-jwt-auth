<?php

class m000000_000002_create_tr_login_activity_table extends \yii\db\Migration
{
    public function safeUp()
    {
        $this->createTable('{{%tr_login_activity}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'activity_type' => $this->string(20)->notNull(), // 'login' or 'logout'
            'activity_time' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'ip_address' => $this->string(45),
            'user_agent' => $this->text(),
        ]);

        $this->addForeignKey(
            'fk_tr_login_activity_user_id',
            '{{%tr_login_activity}}',
            'user_id',
            '{{%ms_user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createIndex('idx_tr_login_activity_user_id', '{{%tr_login_activity}}', 'user_id');
        $this->createIndex('idx_tr_login_activity_type', '{{%tr_login_activity}}', 'activity_type');
        $this->createIndex('idx_tr_login_activity_time', '{{%tr_login_activity}}', 'activity_time');


    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_tr_login_activity_user_id', '{{%tr_login_activity}}');
        $this->dropTable('{{%tr_login_activity}}');
    }
}