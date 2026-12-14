<?php

declare(strict_types=1);

namespace app\commands;

use app\components\InstallmentGeneratorService;
use app\models\InstallmentPlans;
use yii\console\Controller;
use yii\console\ExitCode;

class InstallmentsController extends Controller
{
    public function actionGenerate(): int
    {
        $plans = InstallmentPlans::find()
            ->where(['status' => InstallmentPlans::STATUS_ACTIVE])
            ->all();

        if (empty($plans)) {
            $this->stdout("No active installment plans.\n");
            return ExitCode::OK;
        }

        $totalCreated = 0;
        $generator = new InstallmentGeneratorService();

        foreach ($plans as $plan) {
            $created = $generator->generateForPlan($plan);
            if ($created > 0) {
                $this->stdout("  Plan #{$plan->id} ({$plan->name}): {$created} movements\n");
                $totalCreated += $created;
            }
        }

        $this->stdout("Done. Total created: {$totalCreated}\n");
        return ExitCode::OK;
    }
}
