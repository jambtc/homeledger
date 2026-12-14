<?php

use yii\db\Migration;

class m000000_000014_imported_emails_user_id extends Migration
{
    public function up(): void
    {
        $this->addColumn('imported_emails', 'user_id', $this->integer()->null()->defaultValue(null)->after('household_id'));
    }

    public function down(): void
    {
        $this->dropColumn('imported_emails', 'user_id');
    }
}
