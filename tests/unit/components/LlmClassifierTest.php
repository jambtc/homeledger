<?php

namespace tests\unit\components;

use app\components\LlmClassifier;
use Codeception\Test\Unit;

class LlmClassifierTest extends Unit
{
    public function testMissingDirectionDoesNotDefaultToExpense(): void
    {
        $this->assertNull($this->parse(['confidence' => 0.99, 'category_id' => 1]));
        $this->assertNull($this->parse(['confidence' => 0.99, 'transaction_type' => 'invalid']));
    }

    public function testIncomeCannotUseExpenseCategory(): void
    {
        $result = $this->parse(['confidence' => 0.99, 'transaction_type' => 'income', 'category_id' => 1]);
        $this->assertSame('income', $result->transactionType);
        $this->assertNull($result->categoryId);
        $result = $this->parse(['confidence' => 0.99, 'transaction_type' => 'income', 'category_id' => 2]);
        $this->assertSame(2, $result->categoryId);
    }

    private function parse(array $data)
    {
        $method = new \ReflectionMethod(LlmClassifier::class, 'parseResponse');
        $method->setAccessible(true);
        return $method->invoke(null, json_encode($data), [
            ['id' => 1, 'name' => 'Bills', 'type' => 'expense'],
            ['id' => 2, 'name' => 'Salary', 'type' => 'income'],
        ]);
    }
}
