<?php

use yii\db\Migration;

class m000000_000005_init_settings extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%settings}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(256),
            'description' => $this->string(256)->notNull(),
            'value' => $this->string(2048),
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%settings}}');
    }
}
