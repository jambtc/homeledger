<?php

declare(strict_types=1);

use app\models\BudgetCategories;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Transactions;
use app\models\Users;

defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_DEBUG') or define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';
new yii\console\Application(require $root . '/config/console.php');
if (getenv('HOMELEDGER_E2E_SEED') !== '1' || !preg_match('/dbname=homeledger_sip41(?:;|$)/', Yii::$app->db->dsn)) {
    throw new RuntimeException('Merge fixtures require the explicitly enabled isolated demo database.');
}
$user = Users::findOne(['username' => 'theme-demo@example.test']);
if (!$user) throw new RuntimeException('Seed the theme demo first.');
if (BudgetCategories::find()->where(['household_id' => $user->household_id, 'slug' => 'sip042-e2e'])->exists()) {
    echo "Merge demo already seeded.\n";
    exit(0);
}
Yii::$app->db->transaction(function () use ($user) {
    $category = new BudgetCategories(['household_id' => $user->household_id, 'name' => 'SIP042 fixture', 'slug' => 'sip042-e2e', 'type' => 'expense', 'is_active' => 1, 'grid_visible' => 1]);
    $category->save(false);
    $subcategory = new BudgetCategories(['household_id' => $user->household_id, 'parent_id' => $category->id, 'name' => 'Invoice payment', 'slug' => 'sip042-e2e-sub', 'type' => 'expense', 'is_active' => 1, 'grid_visible' => 1]);
    $subcategory->save(false);
    foreach (['Invoice', 'PayPal', 'Bank'] as $label) {
        $movement = new Transactions(['household_id' => $user->household_id, 'type' => 'expense', 'transaction_date' => '2026-11-04', 'amount' => '46.00', 'category_id' => $category->id, 'subcategory_id' => $subcategory->id, 'description' => 'SIP042 fixture ' . $label, 'notes' => 'Original ' . $label, 'source' => 'manual', 'created_by' => $user->id]);
        $movement->save(false);
        $email = new ImportedEmails(['household_id' => $user->household_id, 'message_id' => 'sip042-e2e-' . $label, 'from_email' => 'fixture@example.test', 'subject' => 'SIP042 evidence ' . $label, 'received_at' => time(), 'status' => 'parsed']);
        $email->save(false);
        $draft = new ImportedTransactions(['household_id' => $user->household_id, 'imported_email_id' => $email->id, 'transaction_type' => 'expense', 'transaction_date' => '2026-11-04', 'amount' => '46.00', 'currency' => 'EUR', 'status' => 'confirmed', 'transaction_id' => $movement->id]);
        $draft->save(false);
    }
});
echo "Merge demo seeded.\n";
