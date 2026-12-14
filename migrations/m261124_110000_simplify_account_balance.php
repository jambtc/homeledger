<?php

use yii\db\Migration;

class m261124_110000_simplify_account_balance extends Migration
{
    public function safeUp()
    {
        // The balance is now the reference amount plus movements recorded after it: settlements are dropped.
        $this->dropTable('account_posting_audits');
        $this->dropTable('account_postings');
        $this->dropColumn('balance_references', 'same_day_json');
        $this->dropColumn('balance_references', 'reason');
    }

    public function safeDown()
    {
        // Structure only: dropped settlements cannot be restored.
        $this->addColumn('balance_references', 'reason', $this->string(255)->notNull()->defaultValue('')->after('observed_at'));
        $this->addColumn('balance_references', 'same_day_json', $this->text()->after('observed_at'));
        $this->update('balance_references', ['same_day_json' => '[]']);
        $this->alterColumn('balance_references', 'same_day_json', $this->text()->notNull());
        $this->createTable('account_postings', [
            'transaction_id' => $this->integer()->notNull(), 'household_id' => $this->integer()->notNull(),
            'status' => $this->string(16)->notNull(), 'paid_on' => $this->date(), 'due_on' => $this->date(),
            'updated_by' => $this->integer()->notNull(), 'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY ([[transaction_id]])',
        ]);
        $this->addForeignKey('fk_posting_transaction', 'account_postings', 'transaction_id', 'transactions', 'id', 'RESTRICT');
        $this->createIndex('idx_posting_household', 'account_postings', ['household_id', 'paid_on']);
        $this->createIndex('idx_posting_due', 'account_postings', ['household_id', 'status', 'due_on']);
        $this->createTable('account_posting_audits', [
            'id' => $this->primaryKey(), 'household_id' => $this->integer()->notNull(),
            'transaction_id' => $this->integer()->notNull(), 'before_json' => $this->text()->notNull(),
            'after_json' => $this->text()->notNull(), 'reason' => $this->string(255)->notNull(),
            'created_by' => $this->integer()->notNull(), 'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_posting_audit', 'account_posting_audits', ['household_id', 'transaction_id']);
    }
}
