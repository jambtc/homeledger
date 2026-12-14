<?php

use yii\db\Migration;

class m000000_000003_init_households extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%households}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(120)->notNull(),
            'currency' => $this->char(3)->notNull()->defaultValue('EUR'),
            'fiscal_year_start_month' => $this->tinyInteger()->notNull()->defaultValue(1),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer(),
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%households}}');
    }
}
