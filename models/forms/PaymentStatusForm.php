<?php

declare(strict_types=1);

namespace app\models\forms;

use app\components\PaymentEvidence;
use app\models\BalanceReferences;

class PaymentStatusForm extends \yii\base\Model
{
    public $id;
    public $status;
    public $paid_on;

    public function rules(): array
    {
        return [
            [['id', 'status'], 'required'],
            ['id', 'integer', 'min' => 1],
            ['status', 'in', 'range' => [PaymentEvidence::PAID, PaymentEvidence::DUE], 'strict' => true],
            ['paid_on', 'required', 'when' => static fn(self $form): bool => $form->status === PaymentEvidence::PAID],
            ['paid_on', 'date', 'format' => 'php:Y-m-d', 'min' => '2000-01-01', 'max' => BalanceReferences::now()->format('Y-m-d')],
        ];
    }

    public function formName(): string
    {
        return 'PaymentStatusForm';
    }
}
