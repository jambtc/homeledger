<?php

use yii\db\Migration;

class m000000_000006_init_budget_categories extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%budget_categories}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'parent_id' => $this->integer(),
            'type' => $this->string(16)->notNull()->comment('income, expense, both'),
            'name' => $this->string(120)->notNull(),
            'slug' => $this->string(140)->notNull(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
            'is_active' => $this->boolean()->notNull()->defaultValue(1),
            'grid_visible' => $this->boolean()->notNull()->defaultValue(1),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer(),
        ]);

        $this->addForeignKey('fk_budgetcat_household', '{{%budget_categories}}', 'household_id', '{{%households}}', 'id');
        $this->addForeignKey('fk_budgetcat_parent', '{{%budget_categories}}', 'parent_id', '{{%budget_categories}}', 'id', 'SET NULL');
        $this->createIndex('idx_budgetcat_household_type', '{{%budget_categories}}', ['household_id', 'type']);
    }

    public function safeDown()
    {
        $this->dropTable('{{%budget_categories}}');
    }
}
