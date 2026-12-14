<?php

declare(strict_types=1);

namespace app\components;

use app\models\forms\TransactionMergeForm;
use app\models\ImportedTransactions;
use app\models\TransactionMerges;
use app\models\Transactions;
use app\models\Users;
use Yii;
use yii\db\Expression;
use yii\helpers\Json;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

final class TransactionMergeService
{
    public function preview(int $householdId, int $userId, TransactionMergeForm $form): array
    {
        $this->authorize($householdId, $userId);
        $this->validateSelection($form);
        return $this->selection($householdId, $form, false);
    }

    // Read-only recovery view; merge() still enforces every compatibility check.
    public function reviewSelection(int $householdId, int $userId, TransactionMergeForm $form): array
    {
        $this->authorize($householdId, $userId);
        $this->validateSelection($form);
        return $this->readSelection($householdId, $form, false);
    }

    public function merge(int $householdId, int $userId, TransactionMergeForm $form): TransactionMerges
    {
        $this->authorize($householdId, $userId);
        if (!$form->validate()) throw new BadRequestHttpException(Yii::t('app', 'Invalid merge request.'));
        return Yii::$app->db->transaction(function () use ($householdId, $userId, $form) {
            $this->lockHousehold($householdId);
            $request = $this->request($form);
            $existing = TransactionMerges::findOne(['request_token' => $form->request_token]);
            if ($existing !== null) {
                if ((int)$existing->household_id !== $householdId || $existing->undone_at !== null
                    || $existing->snapshot()['request'] !== $request) $this->conflict();
                return $existing;
            }
            $selection = $this->selection($householdId, $form, true);
            if (!hash_equals($selection['fingerprint'], $form->fingerprint)) $this->conflict();
            $before = $selection['before'];
            $primaryId = (int)$form->primary_id;
            $changes = [];
            foreach (TransactionMergeForm::FIELDS as $field) {
                $source = $before['transactions'][$request['field_sources'][$field]];
                if ($field === 'category') {
                    $changes['category_id'] = $source['category_id'];
                    $changes['subcategory_id'] = $source['subcategory_id'];
                } else {
                    $changes[$field] = $source[$field];
                }
            }
            foreach ($before['transactions'] as $row) {
                if ($row['installment_plan_id'] !== null) {
                    if ($changes['transaction_date'] !== $row['transaction_date']) {
                        throw new ConflictHttpException(Yii::t('app', 'Keep the installment due date when merging this payment.'));
                    }
                    $changes['installment_plan_id'] = $row['installment_plan_id'];
                }
            }
            foreach ($before['transactions'] as $id => $row) {
                $values = $id === $primaryId ? $changes : ['merged_into_id' => $primaryId];
                $values['updated_at'] = time();
                $values['revision'] = new Expression('[[revision]] + 1');
                if (Transactions::updateAll($values, ['id' => $id, 'household_id' => $householdId, 'revision' => $row['revision'], 'merged_into_id' => null]) !== 1) $this->conflict();
            }
            ImportedTransactions::updateAll(['transaction_id' => $primaryId, 'updated_at' => time()], [
                'household_id' => $householdId, 'transaction_id' => $form->duplicate_ids,
            ]);
            $after = [
                'transactions' => $this->rows(Transactions::find()->withMerged()->where(['household_id' => $householdId, 'id' => array_keys($before['transactions'])]), false),
                'evidence' => $this->evidence($householdId, array_keys($before['transactions']), true),
            ];
            $merge = new TransactionMerges([
                'household_id' => $householdId, 'primary_transaction_id' => $primaryId,
                'request_token' => $form->request_token, 'created_by' => $userId, 'created_at' => time(),
                'snapshot_json' => Json::encode(['request' => $request, 'before' => $before, 'after' => $after]),
            ]);
            if (!$merge->save(false)) throw new \RuntimeException('Cannot record merge audit.');
            Yii::info(sprintf('user #%d merged movements into #%d (audit #%d)', $userId, $primaryId, $merge->id), __METHOD__);
            return $merge;
        });
    }

    public function undo(int $householdId, int $userId, int $mergeId): void
    {
        $this->authorize($householdId, $userId);
        Yii::$app->db->transaction(function () use ($householdId, $userId, $mergeId) {
            $this->lockHousehold($householdId);
            $merge = TransactionMerges::findOne(['id' => $mergeId, 'household_id' => $householdId]);
            if ($merge === null) throw new NotFoundHttpException();
            if ($merge->undone_at !== null) return;
            $snapshot = $merge->snapshot();
            $currentRows = $this->rows(Transactions::find()->withMerged()->where([
                'household_id' => $householdId, 'id' => array_keys($snapshot['after']['transactions']),
            ]), true);
            $evidenceIds = array_keys($snapshot['after']['evidence']);
            $currentEvidence = $this->rows(ImportedTransactions::find()->where(['household_id' => $householdId, 'id' => $evidenceIds]), true);
            if ($currentRows !== $snapshot['after']['transactions'] || $currentEvidence !== $snapshot['after']['evidence']) $this->conflict();
            // Restore only tracked evidence: messages linked after the merge stay on the principal.
            foreach ($snapshot['before']['evidence'] as $id => $row) {
                ImportedTransactions::updateAll(['transaction_id' => $row['transaction_id'], 'updated_at' => time()], ['id' => $id, 'household_id' => $householdId]);
            }
            foreach ($snapshot['before']['transactions'] as $id => $row) {
                unset($row['id'], $row['household_id'], $row['created_at'], $row['revision']);
                $row['updated_at'] = time();
                $row['revision'] = new Expression('[[revision]] + 1');
                Transactions::updateAll($row, ['id' => $id, 'household_id' => $householdId]);
            }
            $merge->undone_by = $userId;
            $merge->undone_at = time();
            $merge->save(false);
            Yii::info(sprintf('user #%d undid merge #%d', $userId, $mergeId), __METHOD__);
        });
    }

    private function selection(int $householdId, TransactionMergeForm $form, bool $lock): array
    {
        $selection = $this->readSelection($householdId, $form, $lock);
        $records = $selection['before']['transactions'];
        $ids = array_keys($records);
        $primary = $records[(int)$form->primary_id];
        foreach ($records as $row) {
            if ($row['merged_into_id'] !== null || $row['type'] !== $primary['type']
                || bccomp((string)$row['amount'], (string)$primary['amount'], 2) !== 0) $this->conflict();
        }
        $plans = array_unique(array_filter(array_column($records, 'installment_plan_id'), static fn($id) => $id !== null));
        if (count($plans) > 1) $this->conflict();
        $dueDates = [];
        foreach ($records as $row) {
            if ($row['installment_plan_id'] !== null) $dueDates[] = $row['transaction_date'];
        }
        if (count(array_unique($dueDates)) > 1) $this->conflict();
        if (TransactionMerges::find()->where(['household_id' => $householdId, 'primary_transaction_id' => $ids, 'undone_at' => null])->exists()) $this->conflict();
        return $selection;
    }

    private function readSelection(int $householdId, TransactionMergeForm $form, bool $lock): array
    {
        $ids = array_merge([(int)$form->primary_id], $form->duplicate_ids);
        $records = $this->rows(Transactions::find()->withMerged()->where(['household_id' => $householdId, 'id' => $ids]), $lock);
        if (count($records) !== count($ids)) throw new NotFoundHttpException();
        $before = ['transactions' => $records, 'evidence' => $this->evidence($householdId, $ids, $lock)];
        return ['before' => $before, 'fingerprint' => hash('sha256', Json::encode($before))];
    }

    private function evidence(int $householdId, array $ids, bool $lock): array
    {
        return $this->rows(ImportedTransactions::find()->where(['household_id' => $householdId, 'transaction_id' => $ids]), $lock);
    }

    private function rows(\yii\db\ActiveQuery $query, bool $lock): array
    {
        $command = $query->orderBy(['id' => SORT_ASC])->asArray()->createCommand();
        $rows = $lock
            ? Yii::$app->db->createCommand($command->sql . ' FOR UPDATE', $command->params)->queryAll()
            : $command->queryAll();
        $result = [];
        foreach ($rows as $row) $result[(int)$row['id']] = $row;
        return $result;
    }

    private function validateSelection(TransactionMergeForm $form): void
    {
        if (!$form->validate(['primary_id', 'duplicate_ids', 'field_sources'])) throw new BadRequestHttpException(Yii::t('app', 'Invalid merge request.'));
    }

    private function request(TransactionMergeForm $form): array
    {
        $sources = [];
        foreach (TransactionMergeForm::FIELDS as $field) $sources[$field] = (int)($form->field_sources[$field] ?? $form->primary_id);
        return ['primary_id' => (int)$form->primary_id, 'duplicate_ids' => $form->duplicate_ids, 'field_sources' => $sources, 'fingerprint' => $form->fingerprint];
    }

    private function authorize(int $householdId, int $userId): void
    {
        if (!Users::find()->where(['id' => $userId, 'household_id' => $householdId, 'is_active' => 1])->exists()) throw new ForbiddenHttpException();
    }

    private function lockHousehold(int $householdId): void
    {
        Yii::$app->db->createCommand('SELECT [[id]] FROM {{%households}} WHERE [[id]] = :id FOR UPDATE', [':id' => $householdId])->queryScalar();
    }

    private function conflict(): void
    {
        throw new ConflictHttpException(Yii::t('app', 'Movements changed or are incompatible. Reload the merge preview.'));
    }
}
