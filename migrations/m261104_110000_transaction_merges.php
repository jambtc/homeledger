<?php

use yii\db\Migration;

class m261104_110000_transaction_merges extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%transactions}}', 'merged_into_id', $this->integer());
        $this->addColumn('{{%transactions}}', 'revision', $this->integer()->notNull()->defaultValue(0));
        $this->createIndex('idx_tx_merged_into', '{{%transactions}}', ['household_id', 'merged_into_id']);
        $this->addForeignKey('fk_tx_merged_into', '{{%transactions}}', 'merged_into_id', '{{%transactions}}', 'id', 'RESTRICT');
        $this->createTable('{{%transaction_merges}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'primary_transaction_id' => $this->integer()->notNull(),
            'request_token' => $this->string(64)->notNull()->unique(),
            'snapshot_json' => 'MEDIUMTEXT NOT NULL',
            'created_by' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'undone_by' => $this->integer(),
            'undone_at' => $this->integer(),
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->createIndex('idx_merge_primary', '{{%transaction_merges}}', ['household_id', 'primary_transaction_id', 'undone_at']);
        $this->addForeignKey('fk_merge_household', '{{%transaction_merges}}', 'household_id', '{{%households}}', 'id');
    }

    public function safeDown()
    {
        if ((new \yii\db\Query())->from('{{%transaction_merges}}')->exists()) {
            throw new RuntimeException('Undo transaction merges before reverting this migration; audit history must be retained.');
        }
        $this->dropTable('{{%transaction_merges}}');
        $this->dropForeignKey('fk_tx_merged_into', '{{%transactions}}');
        $this->dropIndex('idx_tx_merged_into', '{{%transactions}}');
        $this->dropColumn('{{%transactions}}', 'merged_into_id');
        $this->dropColumn('{{%transactions}}', 'revision');
    }
}
