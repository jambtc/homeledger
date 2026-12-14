<?php

use yii\db\Migration;

class m000000_000004_init_users extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%users}}', [
            'id' => $this->primaryKey(),
            'username' => $this->string(255)->notNull()->unique(),
            'password' => $this->string(255)->notNull(),
            'email' => $this->string(255)->notNull(),
            'first_name' => $this->string(255)->notNull(),
            'last_name' => $this->string(255)->notNull(),
            'activationCode' => $this->string(255),
            'authKey' => $this->string(255),
            'accessToken' => $this->text(),
            'role_id' => $this->integer()->notNull(),
            'household_id' => $this->integer(),
            'is_active' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->addForeignKey('fk_users_role', '{{%users}}', 'role_id', '{{%roles}}', 'id');
        $this->addForeignKey('fk_users_household', '{{%users}}', 'household_id', '{{%households}}', 'id', 'SET NULL');
    }

    public function safeDown()
    {
        $this->dropTable('{{%users}}');
    }
}
