<?php

use yii\db\Migration;

class m000000_000009_init_transactions extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%transactions}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'type' => $this->string(16)->notNull()->comment('income, expense'),
            'transaction_date' => $this->date()->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'category_id' => $this->integer()->notNull(),
            'subcategory_id' => $this->integer(),
            'description' => $this->string(255),
            'notes' => $this->text(),
            'source' => $this->string(24)->notNull()->defaultValue('manual'),
            'import_run_id' => $this->integer(),
            'installment_plan_id' => $this->integer(),
            'created_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer(),
        ]);

        $this->addForeignKey('fk_tx_household', '{{%transactions}}', 'household_id', '{{%households}}', 'id');
        $this->addForeignKey('fk_tx_category', '{{%transactions}}', 'category_id', '{{%budget_categories}}', 'id');
        $this->addForeignKey('fk_tx_subcategory', '{{%transactions}}', 'subcategory_id', '{{%budget_categories}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_tx_import_run', '{{%transactions}}', 'import_run_id', '{{%import_runs}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_tx_installment', '{{%transactions}}', 'installment_plan_id', '{{%installment_plans}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_tx_created_by', '{{%transactions}}', 'created_by', '{{%users}}', 'id', 'SET NULL');
        $this->createIndex('idx_tx_household_date', '{{%transactions}}', ['household_id', 'transaction_date']);
        $this->createIndex('idx_tx_household_type', '{{%transactions}}', ['household_id', 'type']);
    }

    public function safeDown()
    {
        $this->dropTable('{{%transactions}}');
    }
}
