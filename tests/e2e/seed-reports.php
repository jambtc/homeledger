<?php

declare(strict_types=1);

use app\models\{BudgetCategories, Transactions, Users};

defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_DEBUG') or define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';
new yii\console\Application(require $root . '/config/console.php');
if (getenv('HOMELEDGER_E2E_SEED') !== '1' || !preg_match('/dbname=homeledger_sip41(?:;|$)/', Yii::$app->db->dsn)) {
    throw new RuntimeException('Report fixtures require the explicitly enabled isolated demo database.');
}
$user = Users::findOne(['username' => 'theme-demo@example.test']);
if (!$user) throw new RuntimeException('Seed the theme demo first.');
if (BudgetCategories::find()->where(['household_id' => $user->household_id, 'slug' => 'sip045-e2e'])->exists()) {
    echo "Report demo already seeded.\n";
    exit(0);
}
Yii::$app->db->transaction(function () use ($user) {
    $category = new BudgetCategories(['household_id' => $user->household_id, 'name' => 'SIP045 Auto', 'slug' => 'sip045-e2e', 'type' => 'both', 'is_active' => 1, 'grid_visible' => 0]);
    $category->save(false);
    $insurance = new BudgetCategories(['household_id' => $user->household_id, 'parent_id' => $category->id, 'name' => 'SIP045 Insurance', 'slug' => 'sip045-e2e-insurance', 'type' => 'both', 'is_active' => 1, 'grid_visible' => 0]);
    $insurance->save(false);
    foreach ([[2022, '450.00', $insurance->id, 'expense'], [2023, '495.00', $insurance->id, 'expense'],
        [2025, '600.00', $insurance->id, 'expense'], [2022, '100.00', null, 'expense'],
        [2023, '50.00', null, 'expense'], [2023, '30.00', $insurance->id, 'income']] as [$year, $amount, $child, $type]) {
        $movement = new Transactions(['household_id' => $user->household_id, 'category_id' => $category->id, 'subcategory_id' => $child,
            'type' => $type, 'amount' => $amount, 'transaction_date' => $year . '-06-01', 'description' => 'SIP045 synthetic cost history',
            'source' => 'manual', 'created_by' => $user->id]);
        $movement->save(false);
    }
});
echo "Report demo seeded.\n";
