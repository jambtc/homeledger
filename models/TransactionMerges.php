<?php

declare(strict_types=1);

namespace app\models;

class TransactionMerges extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'transaction_merges';
    }

    public function snapshot(): array
    {
        return \yii\helpers\Json::decode($this->snapshot_json);
    }
}
