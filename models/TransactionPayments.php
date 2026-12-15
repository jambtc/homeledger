<?php

declare(strict_types=1);

namespace app\models;

/**
 * Payment status chosen by the user for an expense (SIP-051).
 *
 * @property int $transaction_id
 * @property int $household_id
 * @property string $status
 * @property string|null $paid_on
 * @property int $updated_by
 * @property int $updated_at
 */
class TransactionPayments extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'transaction_payments';
    }
}
