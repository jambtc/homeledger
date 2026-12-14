<?php

declare(strict_types=1);

namespace app\models\forms;

class BalanceReferenceForm extends \yii\base\Model
{
    public $amount;

    public function rules(): array
    {
        return [
            ['amount', 'required'],
            ['amount', 'filter', 'filter' => static fn($value) => is_string($value) ? str_replace(',', '.', trim($value)) : $value],
            ['amount', 'match', 'pattern' => '/^-?\d{1,10}(?:\.\d{1,2})?$/D'],
        ];
    }

    public function attributeLabels(): array
    {
        return ['amount' => \Yii::t('app', 'Current account balance')];
    }
}
