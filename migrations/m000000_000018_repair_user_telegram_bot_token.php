<?php

use yii\db\Migration;

class m000000_000018_repair_user_telegram_bot_token extends Migration
{
    public function safeUp(): void
    {
        $schema = $this->db->getTableSchema('{{%users}}', true);
        if ($schema !== null && $schema->getColumn('telegram_bot_token') === null) {
            $this->addColumn('{{%users}}', 'telegram_bot_token', $this->string(120)->null()->defaultValue(null)->after('created_by'));
        }
    }

    public function safeDown(): void
    {
        $schema = $this->db->getTableSchema('{{%users}}', true);
        if ($schema !== null && $schema->getColumn('telegram_bot_token') !== null) {
            $this->dropColumn('{{%users}}', 'telegram_bot_token');
        }
    }
}
