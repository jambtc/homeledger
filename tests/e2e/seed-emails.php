<?php

declare(strict_types=1);

use app\models\{BudgetCategories, ImportedEmails, ImportedTransactions, Users};

defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_DEBUG') or define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';
new yii\console\Application(require $root . '/config/console.php');
if (getenv('HOMELEDGER_E2E_SEED') !== '1' || !preg_match('/dbname=homeledger_sip41(?:;|$)/', Yii::$app->db->dsn)) {
    throw new RuntimeException('Email fixtures require the explicitly enabled isolated demo database.');
}
$owner = Users::findOne(['username' => 'theme-demo@example.test']);
if (!$owner) throw new RuntimeException('Seed the theme demo first.');
$category = BudgetCategories::findOne(['household_id' => $owner->household_id, 'slug' => 'sip025-e2e']);
if ($category === null) {
    $category = new BudgetCategories(['household_id' => $owner->household_id, 'name' => 'SIP025 fixture', 'slug' => 'sip025-e2e', 'type' => 'both', 'is_active' => 1, 'grid_visible' => 1]);
    $category->save(false);
}
Yii::$app->db->transaction(function () use ($owner, $category) {
    foreach ([320, 1280] as $width) {
        foreach (['Income' => ['income', '84.31'], 'Bank' => ['expense', '46.00'], 'Reject' => ['expense', '8.19']] as $label => [$type, $amount]) {
            $messageId = 'sip025-e2e-' . $width . '-' . $label;
            if (ImportedEmails::find()->where(['household_id' => $owner->household_id, 'message_id' => $messageId])->exists()) continue;
            $description = 'SIP025 E2E ' . $width . ' ' . $label;
            $email = new ImportedEmails(['household_id' => $owner->household_id, 'message_id' => $messageId, 'from_email' => 'fixture@example.test',
                'subject' => $description, 'body_text' => 'Synthetic email, no external mailbox.', 'received_at' => time(), 'status' => ImportedEmails::STATUS_PARSED]);
            $email->save(false);
            $draft = new ImportedTransactions(['household_id' => $owner->household_id, 'imported_email_id' => $email->id,
                'transaction_type' => $type, 'transaction_date' => '2026-11-05', 'amount' => $amount, 'currency' => 'EUR',
                'description' => $description, 'category_id' => $category->id, 'status' => ImportedTransactions::STATUS_TO_REVIEW]);
            $draft->save(false);
        }
    }
});
echo "Email UI demo seeded.\n";
