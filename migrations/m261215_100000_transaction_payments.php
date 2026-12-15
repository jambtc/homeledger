<?php

use yii\db\Migration;

/**
 * SIP-051: payment status chosen by the user. Kept out of the transactions table because
 * undoing a merge compares whole movement rows with the snapshot taken at merge time.
 */
class m261215_100000_transaction_payments extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%transaction_payments}}', [
            'transaction_id' => $this->integer()->notNull(),
            'household_id' => $this->integer()->notNull(),
            'status' => $this->string(8)->notNull(),
            'paid_on' => $this->date(),
            'updated_by' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY ([[transaction_id]])',
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->createIndex('idx_tx_payment_household', '{{%transaction_payments}}', ['household_id']);
        $this->addForeignKey('fk_tx_payment_transaction', '{{%transaction_payments}}', 'transaction_id', '{{%transactions}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('{{%transaction_payments}}');
    }
}
