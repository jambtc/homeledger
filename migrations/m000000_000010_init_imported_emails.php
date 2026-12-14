<?php

use yii\db\Migration;

class m000000_000010_init_imported_emails extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%imported_emails}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'message_id' => $this->string(255)->notNull(),
            'from_email' => $this->string(255),
            'from_name' => $this->string(255),
            'subject' => $this->string(500),
            'body_text' => $this->text(),
            'body_html' => 'MEDIUMTEXT',
            'received_at' => $this->integer(),
            'has_attachments' => $this->tinyInteger()->notNull()->defaultValue(0),
            'status' => $this->string(24)->notNull()->defaultValue('new'),
            'error_message' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer(),
        ]);

        $this->createIndex('idx_ie_household_msgid', '{{%imported_emails}}', ['household_id', 'message_id'], true);
        $this->createIndex('idx_ie_status', '{{%imported_emails}}', ['household_id', 'status']);
        $this->addForeignKey('fk_ie_household', '{{%imported_emails}}', 'household_id', '{{%households}}', 'id');
    }

    public function safeDown()
    {
        $this->dropTable('{{%imported_emails}}');
    }
}
