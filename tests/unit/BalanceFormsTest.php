<?php

use app\models\forms\BalanceReferenceForm;

class BalanceFormsTest extends \Codeception\Test\Unit
{
    protected function _before(): void
    {
        new \yii\console\Application(['id' => 'balance-forms-unit', 'basePath' => dirname(__DIR__, 2)]);
    }

    protected function _after(): void
    {
        Yii::$app = null;
    }

    public function testNegativeBalanceAndCommaAreAccepted(): void
    {
        $form = new BalanceReferenceForm(['amount' => ' -1,20 ']);
        $this->assertTrue($form->validate());
        $this->assertSame('-1.20', $form->amount);
        $this->assertTrue((new BalanceReferenceForm(['amount' => '0']))->validate());
    }

    public function testInvalidBalancesFail(): void
    {
        foreach (['', null, '1,2.3', '1.234,56', 'NaN', '1e3', '10000000000', '1.999', ['bad']] as $amount) {
            $this->assertFalse((new BalanceReferenceForm(['amount' => $amount]))->validate(), json_encode($amount));
        }
    }
}
