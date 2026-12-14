<?php

declare(strict_types=1);

use yii\db\Migration;

class m000000_000015_utf8mb4_text_columns extends Migration
{
    public function safeUp(): void
    {
        // Convert text/blob columns that may carry emoji or arbitrary Unicode
        $tables = [
            'imported_emails' => [
                ['body_text',    'TEXT',       'utf8mb4', 'utf8mb4_unicode_ci'],
                ['body_html',    'MEDIUMTEXT', 'utf8mb4', 'utf8mb4_unicode_ci'],
                ['subject',      'VARCHAR(998)','utf8mb4','utf8mb4_unicode_ci'],
                ['from_name',    'VARCHAR(255)','utf8mb4','utf8mb4_unicode_ci'],
                ['error_message','TEXT',        'utf8mb4','utf8mb4_unicode_ci'],
            ],
            'imported_transactions' => [
                ['description', 'VARCHAR(255)', 'utf8mb4', 'utf8mb4_unicode_ci'],
                ['merchant',    'VARCHAR(255)', 'utf8mb4', 'utf8mb4_unicode_ci'],
            ],
            'transactions' => [
                ['description', 'VARCHAR(512)', 'utf8mb4', 'utf8mb4_unicode_ci'],
                ['notes',       'TEXT',         'utf8mb4', 'utf8mb4_unicode_ci'],
            ],
        ];

        foreach ($tables as $table => $columns) {
            foreach ($columns as [$col, $type, $charset, $collation]) {
                $this->execute(
                    "ALTER TABLE `{$table}` MODIFY `{$col}` {$type} CHARACTER SET {$charset} COLLATE {$collation} NULL"
                );
            }
        }
    }

    public function safeDown(): void
    {
        // Intentionally not reversing — downgrading to utf8 would truncate data
        echo "m000000_000015_utf8mb4_text_columns: safeDown is a no-op.\n";
    }
}
