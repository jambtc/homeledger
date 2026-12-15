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

    public function testCategoryPairIsRebuiltFromTheIds(): void
    {
        foreach ([
            'as asked' => [3, 31, 3, 31],
            'swapped' => [31, 3, 3, 31],
            'subcategory in both fields' => [31, 31, 3, 31],
            'subcategory only' => [null, 31, 3, 31],
            'macro area only' => ['3', null, 3, null],
            'macro area in both fields' => [3, 3, 3, null],
            'subcategory of another macro area' => [1, 31, 1, null],
            'two subcategories' => [31, 32, null, null],
            'two macro areas' => [1, 3, null, null],
            'subcategory of an income' => [21, null, null, null],
            'unknown or malformed' => [99, ['31'], null, null],
        ] as $case => [$category, $subcategory, $expectedCategory, $expectedSubcategory]) {
            $result = $this->parse(['confidence' => 0.9, 'transaction_type' => 'expense', 'category_id' => $category, 'subcategory_id' => $subcategory]);
            $this->assertSame([$expectedCategory, $expectedSubcategory], [$result->categoryId, $result->subcategoryId], $case);
        }
    }

    private function parse(array $data)
    {
        $method = new \ReflectionMethod(LlmClassifier::class, 'parseResponse');
        $method->setAccessible(true);
        return $method->invoke(null, json_encode($data), [
            ['id' => 1, 'name' => 'Bills', 'type' => 'expense'],
            ['id' => 2, 'name' => 'Salary', 'type' => 'income', 'subcategories' => [['id' => 21, 'name' => 'Bonus']]],
            ['id' => 3, 'name' => 'Home', 'type' => 'expense', 'subcategories' => [['id' => 31, 'name' => 'Condo'], ['id' => 32, 'name' => 'Rent']]],
        ]);
    }
}
