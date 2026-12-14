<?php

use yii\db\Migration;

class m000000_000007_init_installment_plans extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%installment_plans}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'category_id' => $this->integer()->notNull(),
            'subcategory_id' => $this->integer(),
            'name' => $this->string(160)->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'start_date' => $this->date()->notNull(),
            'end_date' => $this->date(),
            'day_of_month' => $this->tinyInteger()->notNull()->defaultValue(1),
            'status' => $this->string(24)->notNull()->defaultValue('active'),
            'notes' => $this->text(),
            'created_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer(),
        ]);

        $this->addForeignKey('fk_installment_household', '{{%installment_plans}}', 'household_id', '{{%households}}', 'id');
        $this->addForeignKey('fk_installment_category', '{{%installment_plans}}', 'category_id', '{{%budget_categories}}', 'id');
        $this->addForeignKey('fk_installment_subcategory', '{{%installment_plans}}', 'subcategory_id', '{{%budget_categories}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_installment_created_by', '{{%installment_plans}}', 'created_by', '{{%users}}', 'id', 'SET NULL');
    }

    public function safeDown()
    {
        $this->dropTable('{{%installment_plans}}');
    }
}
