<?php

declare(strict_types=1);

namespace app\components;

use app\models\InstallmentPlans;
use app\models\Transactions;
use DateTimeImmutable;
use Yii;

class InstallmentGeneratorService
{
    public function generateAll(?DateTimeImmutable $today = null): int
    {
        $plans = InstallmentPlans::find()
            ->where(['status' => InstallmentPlans::STATUS_ACTIVE])
            ->all();

        $created = 0;
        foreach ($plans as $plan) {
            $created += $this->generateForPlan($plan, null, $today);
        }

        return $created;
    }

    public function generateForPlan(InstallmentPlans $plan, ?int $createdBy = null, ?DateTimeImmutable $today = null): int
    {
        if (!$plan->isActive()) {
            return 0;
        }

        $householdId = (int)$plan->household_id;
        $startDate = new DateTimeImmutable((string)$plan->start_date);
        $endDate = $plan->end_date !== null
            ? new DateTimeImmutable((string)$plan->end_date)
            : $this->lastDayOfCurrentMonth($today);
        $today = $today ?? new DateTimeImmutable('today');
        $limit = $endDate < $today ? $endDate : $today;

        if ($startDate > $limit) {
            return 0;
        }

        $existing = Transactions::find()->withMerged()
            ->where(['installment_plan_id' => $plan->id, 'household_id' => $householdId])
            ->select('transaction_date')
            ->column();
        $existingSet = array_flip($existing);

        $created = 0;
        foreach (self::dueDates($plan, (string)$plan->start_date, $limit->format('Y-m-d')) as $date) {
            if (isset($existingSet[$date])) {
                continue;
            }
            $transaction = $this->buildTransaction($plan, $householdId, $date, $createdBy);
            if ($transaction->save()) {
                $existingSet[$date] = true;
                $created++;
            } else {
                Yii::error('[InstallmentGenerator] Cannot save transaction: ' . json_encode($transaction->errors), __METHOD__);
            }
        }

        return $created;
    }

    /**
     * Monthly due dates of the plan between $from and $to (inclusive, Y-m-d),
     * clamped to the plan start/end and to the last day of short months.
     *
     * @return string[]
     */
    public static function dueDates(InstallmentPlans $plan, string $from, string $to): array
    {
        if ($from < (string)$plan->start_date) {
            $from = (string)$plan->start_date;
        }
        if ($plan->end_date !== null && $to > (string)$plan->end_date) {
            $to = (string)$plan->end_date;
        }
        $dates = [];
        $current = (new DateTimeImmutable($from))->modify('first day of this month');
        $last = new DateTimeImmutable($to);
        while ($current <= $last) {
            $day = min((int)$plan->day_of_month, (int)$current->format('t'));
            $date = $current->format('Y-m-') . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
            if ($date >= $from && $date <= $to) {
                $dates[] = $date;
            }
            $current = $current->modify('first day of next month');
        }

        return $dates;
    }

    private function buildTransaction(InstallmentPlans $plan, int $householdId, string $date, ?int $createdBy): Transactions
    {
        $transaction = new Transactions();
        $transaction->household_id = $householdId;
        $transaction->type = Transactions::TYPE_EXPENSE;
        $transaction->transaction_date = $date;
        $transaction->amount = (float)$plan->amount;
        $transaction->category_id = (int)$plan->category_id;
        $transaction->subcategory_id = $plan->subcategory_id !== null ? (int)$plan->subcategory_id : null;
        $transaction->description = (string)$plan->name;
        $transaction->source = Transactions::SOURCE_INSTALLMENT;
        $transaction->installment_plan_id = (int)$plan->id;
        $transaction->created_by = $createdBy;

        return $transaction;
    }

    private function lastDayOfCurrentMonth(?DateTimeImmutable $today): DateTimeImmutable
    {
        $today = $today ?? new DateTimeImmutable('today');
        return $today->modify('last day of this month');
    }
}
