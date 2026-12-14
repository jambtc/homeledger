<?php

declare(strict_types=1);

use app\models\forms\ReportCategoryFilter;

final class ReportCategoryFilterTest extends \Codeception\Test\Unit
{
    public function testIdentifiersAreNormalizedWithoutAcceptingMalformedValues(): void
    {
        foreach ([null, '', 1, '42', '2147483647'] as $value) {
            $form = new ReportCategoryFilter(['category_id' => $value, 'subcategory_id' => $value]);
            $this->assertTrue($form->validate());
            $this->assertSame($value === null || $value === '' ? null : (int)$value, $form->category_id);
        }
        foreach ([0, '0', -1, '01', '1.0', 1.5, true, [], ['1'], '2147483648', '1 OR 1=1', "1\n"] as $value) {
            $form = new ReportCategoryFilter(['category_id' => $value, 'subcategory_id' => $value]);
            $this->assertFalse($form->validate());
            $this->assertTrue($form->hasErrors('category_id'));
            $this->assertTrue($form->hasErrors('subcategory_id'));
        }
    }
}
