<?php

declare(strict_types=1);

namespace app\commands;

use app\components\EmailImportService;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\UserImapSettings;
use app\models\Users;
use yii\console\Controller;
use yii\console\ExitCode;

class EmailImportController extends Controller
{
    /**
     * Read new emails + process pending for all enabled users (or a specific user).
     * Called by cron every 5 minutes.
     */
    public function actionPoll(?int $userId = null): int
    {
        $service = new EmailImportService();

        $settings = $this->resolveSettings($userId);
        if (empty($settings)) {
            $this->stdout("No users with IMAP enabled.\n");
            return ExitCode::OK;
        }

        foreach ($settings as $s) {
            $uid = (int)$s->user_id;
            $user = Users::findOne($uid);
            if (!$user || !$user->household_id) {
                $this->stdout("[user #{$uid}] No household — skip.\n");
                continue;
            }
            $hid = (int)$user->household_id;

            $this->stdout("[user #{$uid} / household #{$hid}] Reading emails...\n");
            $newEmails = $service->readEmails($uid, $hid);
            $this->stdout("[user #{$uid}] Saved {$newEmails} new email(s).\n");

            $drafts = $service->processPending($hid);
            $this->stdout("[household #{$hid}] Created {$drafts} draft(s).\n");
        }

        return ExitCode::OK;
    }

    /**
     * Read ALL emails (including already-read ones) + process pending.
     * Use this once to backfill historical emails. Dedup by message_id prevents duplicates.
     */
    public function actionPollAll(?int $userId = null): int
    {
        $service = new EmailImportService();

        $settings = $this->resolveSettings($userId);
        if (empty($settings)) {
            $this->stdout("No users with IMAP enabled.\n");
            return ExitCode::OK;
        }

        foreach ($settings as $s) {
            $uid = (int)$s->user_id;
            $user = Users::findOne($uid);
            if (!$user || !$user->household_id) {
                $this->stdout("[user #{$uid}] No household — skip.\n");
                continue;
            }
            $hid = (int)$user->household_id;

            $this->stdout("[user #{$uid} / household #{$hid}] Reading ALL emails (incl. read)...\n");
            $newEmails = $service->readAllEmails($uid, $hid);
            $this->stdout("[user #{$uid}] Saved {$newEmails} new email(s).\n");

            $drafts = $service->processPending($hid);
            $this->stdout("[household #{$hid}] Created {$drafts} draft(s).\n");
        }

        return ExitCode::OK;
    }

    /**
     * Only read emails from IMAP (no parsing).
     */
    public function actionReadEmails(?int $userId = null): int
    {
        $service = new EmailImportService();
        foreach ($this->resolveSettings($userId) as $s) {
            $uid  = (int)$s->user_id;
            $user = Users::findOne($uid);
            if (!$user || !$user->household_id) continue;
            $n = $service->readEmails($uid, (int)$user->household_id);
            $this->stdout("[user #{$uid}] Saved {$n} new email(s).\n");
        }
        return ExitCode::OK;
    }

    /**
     * Only process pending emails (no IMAP read).
     */
    public function actionProcessPending(?int $householdId = null): int
    {
        $service = new EmailImportService();

        if ($householdId) {
            $n = $service->processPending($householdId);
            $this->stdout("[household #{$householdId}] Created {$n} draft(s).\n");
            return ExitCode::OK;
        }

        // All households with pending emails
        $hids = \app\models\ImportedEmails::find()
            ->select('household_id')
            ->distinct()
            ->column();

        foreach ($hids as $hid) {
            $n = $service->processPending((int)$hid);
            $this->stdout("[household #{$hid}] Created {$n} draft(s).\n");
        }

        return ExitCode::OK;
    }

    /**
     * Re-fetch a specific email from IMAP and re-parse it.
     * Usage: yii email-import/reparse --emailId=18
     */
    public function actionReparse(int $emailId): int
    {
        $email = ImportedEmails::findOne($emailId);
        if (!$email) {
            $this->stdout("Email #{$emailId} not found.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $hid = (int)$email->household_id;
        $uid = (int)$email->user_id;
        $settings = UserImapSettings::findOne(['user_id' => $uid, 'is_enabled' => 1]);
        if (!$settings) {
            $this->stdout("No IMAP settings for user #{$uid}.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        // Delete existing drafts and the email record so poll-all can re-fetch it
        (new \app\components\MovementPaymentService())->deleteEmailEvidence($hid, $uid, $emailId);
        $email->delete();

        $service = new EmailImportService();
        $this->stdout("[user #{$uid} / household #{$hid}] Re-fetching from IMAP...\n");
        $n = $service->readAllEmails($uid, $hid);
        $this->stdout("[user #{$uid}] Downloaded {$n} email(s).\n");

        $drafts = $service->processPending($hid);
        $this->stdout("[household #{$hid}] Created {$drafts} draft(s).\n");

        return ExitCode::OK;
    }

    /** @return UserImapSettings[] */
    private function resolveSettings(?int $userId): array
    {
        if ($userId !== null) {
            $s = UserImapSettings::findOne(['user_id' => $userId, 'is_enabled' => 1]);
            return $s ? [$s] : [];
        }
        return UserImapSettings::find()->where(['is_enabled' => 1])->all();
    }
}
