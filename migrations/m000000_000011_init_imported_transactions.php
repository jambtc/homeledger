<?php

use yii\db\Migration;

class m000000_000011_init_imported_transactions extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%imported_transactions}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'imported_email_id' => $this->integer()->notNull(),
            'transaction_type' => $this->string(16)->notNull(),
            'transaction_date' => $this->date(),
            'amount' => $this->decimal(12, 2),
            'currency' => $this->string(3)->notNull()->defaultValue('EUR'),
            'description' => $this->string(255),
            'merchant' => $this->string(255),
            'category_id' => $this->integer(),
            'subcategory_id' => $this->integer(),
            'raw_extract' => $this->text(),
            'status' => $this->string(24)->notNull()->defaultValue('to_review'),
            'transaction_id' => $this->integer(),
            'confirmed_by' => $this->integer(),
            'confirmed_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer(),
        ]);

        $this->createIndex('idx_it_household_status', '{{%imported_transactions}}', ['household_id', 'status']);
        $this->addForeignKey('fk_it_household', '{{%imported_transactions}}', 'household_id', '{{%households}}', 'id');
        $this->addForeignKey('fk_it_email', '{{%imported_transactions}}', 'imported_email_id', '{{%imported_emails}}', 'id');
        $this->addForeignKey('fk_it_category', '{{%imported_transactions}}', 'category_id', '{{%budget_categories}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_it_subcategory', '{{%imported_transactions}}', 'subcategory_id', '{{%budget_categories}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_it_transaction', '{{%imported_transactions}}', 'transaction_id', '{{%transactions}}', 'id', 'SET NULL');
        $this->addForeignKey('fk_it_confirmed_by', '{{%imported_transactions}}', 'confirmed_by', '{{%users}}', 'id', 'SET NULL');
    }

    public function safeDown()
    {
        $this->dropTable('{{%imported_transactions}}');
    }
}
