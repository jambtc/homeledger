<?php

declare(strict_types=1);

namespace app\models\forms;

use yii\base\Model;

class TransactionMergeForm extends Model
{
    public const FIELDS = ['transaction_date', 'category', 'description', 'notes'];

    public $primary_id;
    public $duplicate_ids = [];
    public $field_sources = [];
    public $request_token;
    public $fingerprint;
    public $confirmed;

    public function rules(): array
    {
        return [
            ['primary_id', 'integer', 'min' => 1],
            ['duplicate_ids', 'validateIds', 'skipOnEmpty' => false],
            ['field_sources', 'validateSources', 'skipOnEmpty' => false],
            [['request_token', 'fingerprint'], 'required'],
            [['request_token', 'fingerprint'], 'match', 'pattern' => '/\A[a-f0-9]{64}\z/D'],
            ['confirmed', 'compare', 'compareValue' => '1', 'skipOnEmpty' => false],
        ];
    }

    public function validateIds(): void
    {
        if (!is_array($this->duplicate_ids) || count($this->duplicate_ids) < 1 || count($this->duplicate_ids) > 20) {
            $this->addError('duplicate_ids', 'Select between 1 and 20 duplicates.');
            return;
        }
        foreach ($this->duplicate_ids as $id) {
            if (!is_scalar($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/D', (string)$id) || (int)$id === (int)$this->primary_id) {
                $this->addError('duplicate_ids', 'Invalid duplicate selection.');
                return;
            }
        }
        $this->duplicate_ids = array_values(array_unique(array_map('intval', $this->duplicate_ids)));
        sort($this->duplicate_ids, SORT_NUMERIC);
    }

    public function validateSources(): void
    {
        if (!is_array($this->field_sources) || array_diff(array_keys($this->field_sources), self::FIELDS)) {
            $this->addError('field_sources', 'Invalid field selection.');
            return;
        }
        $ids = array_merge([(int)$this->primary_id], is_array($this->duplicate_ids) ? $this->duplicate_ids : []);
        foreach ($this->field_sources as $field => $id) {
            if (!is_scalar($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/D', (string)$id) || !in_array((int)$id, $ids, true)) {
                $this->addError('field_sources', 'Invalid field selection.');
                return;
            }
            $this->field_sources[$field] = (int)$id;
        }
    }
}
