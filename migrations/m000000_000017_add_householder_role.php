<?php

declare(strict_types=1);

use yii\db\Migration;

class m000000_000017_add_householder_role extends Migration
{
    public function up(): void
    {
        $this->insert('{{%roles}}', [
            'description' => 'Householder',
            'level'       => 30,
        ]);
    }

    public function down(): void
    {
        $this->delete('{{%roles}}', ['level' => 30]);
    }
}
