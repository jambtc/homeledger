<?php

use app\models\forms\TransactionMergeForm;

class TransactionMergeFormTest extends \Codeception\Test\Unit
{
    public function testSelectionRejectsMalformedIdsAndSources(): void
    {
        foreach ([[], '2', [[2]], [-1], ['2abc'], [1], array_fill(0, 21, 2)] as $ids) {
            $form = new TransactionMergeForm(['primary_id' => 1, 'duplicate_ids' => $ids]);
            $this->assertFalse($form->validate(['duplicate_ids']));
        }
        foreach ([null, 'bad', ['amount' => 2], ['description' => 3], ['notes' => [2]]] as $sources) {
            $form = new TransactionMergeForm(['primary_id' => 1, 'duplicate_ids' => [2], 'field_sources' => $sources]);
            $this->assertFalse($form->validate(['field_sources']));
        }
    }

    public function testNormalizesSelectionAndRequiresExplicitConfirmation(): void
    {
        $form = new TransactionMergeForm([
            'primary_id' => 1, 'duplicate_ids' => ['3', '2', '2'], 'field_sources' => ['notes' => '2'],
            'request_token' => str_repeat('a', 64), 'fingerprint' => str_repeat('b', 64), 'confirmed' => '1',
        ]);
        $this->assertTrue($form->validate());
        $this->assertSame([2, 3], $form->duplicate_ids);
        $this->assertSame(['notes' => 2], $form->field_sources);
        $form->confirmed = '0';
        $this->assertFalse($form->validate());
    }
}
