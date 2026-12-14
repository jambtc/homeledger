<?php

use yii\db\Migration;

class m261105_120000_account_balance extends Migration
{
    public function safeUp()
    {
        $this->createTable('balance_references', [
            'id' => $this->primaryKey(), 'household_id' => $this->integer()->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(), 'currency' => $this->string(3)->notNull(),
            'observed_at' => $this->dateTime()->notNull(), 'same_day_json' => $this->text()->notNull(),
            'reason' => $this->string(255)->notNull(), 'created_by' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_balance_household', 'balance_references', ['household_id', 'id']);
        $this->addForeignKey('fk_balance_household', 'balance_references', 'household_id', 'households', 'id');
        $this->createTable('account_postings', [
            'transaction_id' => $this->integer()->notNull(), 'household_id' => $this->integer()->notNull(),
            'status' => $this->string(16)->notNull(), 'paid_on' => $this->date(),
            'updated_by' => $this->integer()->notNull(), 'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY ([[transaction_id]])',
        ]);
        $this->addForeignKey('fk_posting_transaction', 'account_postings', 'transaction_id', 'transactions', 'id', 'RESTRICT');
        $this->createIndex('idx_posting_household', 'account_postings', ['household_id', 'paid_on']);
        $this->createTable('account_posting_audits', [
            'id' => $this->primaryKey(), 'household_id' => $this->integer()->notNull(),
            'transaction_id' => $this->integer()->notNull(), 'before_json' => $this->text()->notNull(),
            'after_json' => $this->text()->notNull(), 'reason' => $this->string(255)->notNull(),
            'created_by' => $this->integer()->notNull(), 'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_posting_audit', 'account_posting_audits', ['household_id', 'transaction_id']);
    }

    public function safeDown()
    {
        foreach (['balance_references', 'account_postings', 'account_posting_audits'] as $table) {
            if ((new \yii\db\Query())->from($table)->exists()) throw new RuntimeException('Balance audit data must be retained.');
        }
        $this->dropTable('account_posting_audits');
        $this->dropTable('account_postings');
        $this->dropTable('balance_references');
    }
}
