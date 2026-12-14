<?php

use yii\db\Migration;

class m000000_000013_user_telegram extends Migration
{
    public function up(): void
    {
        $this->addColumn('users', 'telegram_bot_token', $this->string(120)->null()->defaultValue(null));
        $this->addColumn('users', 'telegram_chat_id',   $this->bigInteger()->null()->defaultValue(null));
        $this->addColumn('users', 'telegram_enabled',   $this->tinyInteger(1)->notNull()->defaultValue(0));
    }

    public function down(): void
    {
        $this->dropColumn('users', 'telegram_enabled');
        $this->dropColumn('users', 'telegram_chat_id');
        $this->dropColumn('users', 'telegram_bot_token');
    }
}
