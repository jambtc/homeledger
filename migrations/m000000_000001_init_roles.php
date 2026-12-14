<?php

use yii\db\Migration;

class m000000_000001_init_roles extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%roles}}', [
            'id' => $this->primaryKey(),
            'description' => $this->string(50)->notNull(),
            'level' => $this->integer()->notNull(),
        ]);

        $this->batchInsert('{{%roles}}', ['description', 'level'], [
            ['Administrator', 50],
            ['User', 10],
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%roles}}');
    }
}
