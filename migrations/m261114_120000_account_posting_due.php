<?php

use yii\db\Migration;

class m261114_120000_account_posting_due extends Migration
{
    public function safeUp()
    {
        $this->addColumn('account_postings', 'due_on', $this->date()->after('paid_on'));
        $this->createIndex('idx_posting_due', 'account_postings', ['household_id', 'status', 'due_on']);
    }

    public function safeDown()
    {
        $used = (new \yii\db\Query())->from('account_postings')->where(['or', ['status' => 'expected'], ['not', ['due_on' => null]]])->exists();
        if ($used) throw new RuntimeException('Expected payments and due dates must be retained.');
        $this->dropIndex('idx_posting_due', 'account_postings');
        $this->dropColumn('account_postings', 'due_on');
    }
}
