<?php

use yii\db\Migration;

/**
 * SIP-052: IMAP password and Telegram bot token are stored encrypted, which is longer than the
 * plain value (512 characters become up to ~2900). Existing values are converted by
 * `php yii credentials/encrypt`, not here: a failed migration does not stop the container.
 */
class m261221_100000_widen_credential_columns extends Migration
{
    public function safeUp()
    {
        $this->alterColumn('{{%user_imap_settings}}', 'imap_password', $this->string(3072)->notNull()->defaultValue(''));
        $this->alterColumn('{{%users}}', 'telegram_bot_token', $this->string(1024)->null()->defaultValue(null));
    }

    public function safeDown()
    {
        // Fails while encrypted values are stored: they do not fit the old lengths
        $this->alterColumn('{{%users}}', 'telegram_bot_token', $this->string(120)->null()->defaultValue(null));
        $this->alterColumn('{{%user_imap_settings}}', 'imap_password', $this->string(512)->notNull()->defaultValue(''));
    }
}
