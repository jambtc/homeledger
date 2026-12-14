<?php

use yii\db\Migration;

class m000000_000012_household_imap_settings extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('user_imap_settings', [
            'id'              => $this->primaryKey(),
            'user_id'         => $this->integer()->notNull(),
            'imap_host'       => $this->string(255)->notNull()->defaultValue('imap.gmail.com'),
            'imap_port'       => $this->smallInteger()->notNull()->defaultValue(993),
            'imap_user'       => $this->string(255)->notNull()->defaultValue(''),
            'imap_password'   => $this->string(512)->notNull()->defaultValue(''),
            'imap_encryption' => $this->string(10)->notNull()->defaultValue('ssl'),
            'imap_mailbox'    => $this->string(100)->notNull()->defaultValue('INBOX'),
            'is_enabled'      => $this->tinyInteger(1)->notNull()->defaultValue(0),
            'created_at'      => $this->integer()->notNull(),
            'updated_at'      => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_user_imap_user', 'user_imap_settings', 'user_id', true);

        $this->addForeignKey(
            'fk_user_imap_user',
            'user_imap_settings', 'user_id',
            'users', 'id',
            'CASCADE', 'CASCADE'
        );
    }

    public function safeDown(): void
    {
        $this->dropForeignKey('fk_user_imap_user', 'user_imap_settings');
        $this->dropTable('user_imap_settings');
    }
}
