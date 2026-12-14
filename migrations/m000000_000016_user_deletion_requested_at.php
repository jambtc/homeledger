<?php

declare(strict_types=1);

use yii\db\Migration;

class m000000_000016_user_deletion_requested_at extends Migration
{
    public function up(): void
    {
        $this->addColumn('users', 'deletion_requested_at', $this->integer()->null()->after('telegram_enabled'));
    }

    public function down(): void
    {
        $this->dropColumn('users', 'deletion_requested_at');
    }
}
