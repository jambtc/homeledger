<?php

declare(strict_types=1);

namespace app\commands;

use app\models\BudgetCategories;
use app\models\Households;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\ImportRuns;
use app\models\InstallmentPlans;
use app\models\Transactions;
use app\models\UserImapSettings;
use app\models\Users;
use yii\console\Controller;
use yii\console\ExitCode;

class UserCleanupController extends Controller
{
    /**
     * Delete accounts where deletion was requested more than 24 hours ago,
     * along with all household data if no other members remain.
     * Called by cron once per hour.
     */
    public function actionPurgeDeletions(): int
    {
        $cutoff = time() - 86400;

        $users = Users::find()
            ->andWhere(['IS NOT', 'deletion_requested_at', null])
            ->andWhere(['<=', 'deletion_requested_at', $cutoff])
            ->all();

        if (empty($users)) {
            $this->stdout("No accounts pending deletion.\n");
            return ExitCode::OK;
        }

        foreach ($users as $user) {
            $userId      = (int)$user->id;
            $householdId = $user->household_id ? (int)$user->household_id : null;

            $this->stdout("[user #{$userId}] Deleting {$user->email}...\n");

            // Personal data
            UserImapSettings::deleteAll(['user_id' => $userId]);

            // Delete the user
            $user->delete();
            $this->stdout("[user #{$userId}] User record deleted.\n");

            if ($householdId !== null) {
                $this->purgeHouseholdIfEmpty($householdId, "[user #{$userId}]");
            }
        }

        return ExitCode::OK;
    }

    /**
     * Delete self-registered accounts never activated within user.unactivatedTtl (48 hours),
     * with their household when it has no other members (SIP-050).
     * Called by cron once per hour.
     */
    public function actionPurgeUnactivated(): int
    {
        $cutoff = time() - (int)\Yii::$app->params['user.unactivatedTtl'];

        $users = Users::find()
            ->andWhere(['is_active' => Users::STATUS_ACCOUNT_INSERTED])
            ->andWhere(['IS NOT', 'activationCode', null])
            ->andWhere(['<=', 'created_at', $cutoff])
            ->all();

        if (empty($users)) {
            $this->stdout("No unactivated accounts to delete.\n");
            return ExitCode::OK;
        }

        foreach ($users as $user) {
            $userId      = (int)$user->id;
            $householdId = $user->household_id ? (int)$user->household_id : null;

            UserImapSettings::deleteAll(['user_id' => $userId]);
            $user->delete();
            $this->stdout("[user #{$userId}] Unactivated account deleted.\n");

            if ($householdId !== null) {
                $this->purgeHouseholdIfEmpty($householdId, "[user #{$userId}]");
            }
        }

        return ExitCode::OK;
    }

    private function purgeHouseholdIfEmpty(int $householdId, string $prefix): void
    {
        $remainingMembers = (int)Users::find()
            ->where(['household_id' => $householdId])
            ->count();

        if ($remainingMembers > 0) {
            $this->stdout("{$prefix} Household #{$householdId} has {$remainingMembers} other member(s) — data kept.\n");
            return;
        }

        $this->stdout("{$prefix} Household #{$householdId} is empty — purging all data.\n");

        ImportedTransactions::deleteAll(['household_id' => $householdId]);
        ImportedEmails::deleteAll(['household_id' => $householdId]);
        ImportRuns::deleteAll(['household_id' => $householdId]);
        Transactions::deleteAll(['household_id' => $householdId]);
        InstallmentPlans::deleteAll(['household_id' => $householdId]);
        BudgetCategories::deleteAll(['household_id' => $householdId]);
        Households::deleteAll(['id' => $householdId]);

        $this->stdout("{$prefix} Household #{$householdId} purged.\n");
    }
}
