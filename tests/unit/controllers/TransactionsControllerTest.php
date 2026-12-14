<?php

declare(strict_types=1);

use app\controllers\TransactionsController;

class TransactionsControllerTest extends \Codeception\Test\Unit
{
    private TransactionsController $controller;

    protected function _before()
    {
        $reflection = new ReflectionClass(TransactionsController::class);
        /** @var TransactionsController $controller */
        $controller = $reflection->newInstanceWithoutConstructor();
        $this->controller = $controller;
    }

    public function testNormalizeDecimalAcceptsCommaAndDotDecimals(): void
    {
        $this->assertSame(1.2, $this->normalizeDecimal('1,2'));
        $this->assertSame(1.2, $this->normalizeDecimal('1.2'));
        $this->assertSame(0.5, $this->normalizeDecimal('0,50'));
    }

    public function testNormalizeDecimalSupportsThousandsSeparators(): void
    {
        $this->assertSame(1234.56, $this->normalizeDecimal('1.234,56'));
        $this->assertSame(1234.56, $this->normalizeDecimal('1,234.56'));
        $this->assertSame(1234.0, $this->normalizeDecimal('1 234'));
    }

    public function testNormalizeDecimalRejectsInvalidValues(): void
    {
        $this->assertNull($this->normalizeDecimal(''));
        $this->assertNull($this->normalizeDecimal('abc'));
        $this->assertNull($this->normalizeDecimal('1,2,3'));
        $this->assertNull($this->normalizeDecimal(null));
    }

    private function normalizeDecimal($value): ?float
    {
        /** @var callable $callable */
        $callable = Closure::bind(
            function ($input): ?float {
                return $this->normalizeDecimal($input);
            },
            $this->controller,
            TransactionsController::class
        );

        return $callable($value);
    }
}
