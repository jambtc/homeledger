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
    throw new RuntimeException('Grid fixtures require the explicitly enabled isolated demo database.');
}
$user = Users::findOne(['username' => 'theme-demo@example.test']);
if (!$user) throw new RuntimeException('Seed the theme demo first.');
if (BudgetCategories::find()->where(['household_id' => $user->household_id, 'slug' => 'sip046-e2e'])->exists()) {
    echo "Grid demo already seeded.\n";
    exit(0);
}
Yii::$app->db->transaction(function () use ($user) {
    $category = new BudgetCategories(['household_id' => $user->household_id, 'name' => 'SIP046 Grid', 'slug' => 'sip046-e2e', 'type' => 'both', 'is_active' => 1, 'grid_visible' => 1]);
    $category->save(false);
    foreach (['Insurance', 'Fuel'] as $name) {
        $child = new BudgetCategories(['household_id' => $user->household_id, 'parent_id' => $category->id, 'name' => 'SIP046 ' . $name,
            'slug' => 'sip046-' . strtolower($name), 'type' => 'both', 'is_active' => 1, 'grid_visible' => 1]);
        $child->save(false);
        foreach (($name === 'Insurance' ? [[1, '10.00'], [2, '20.00']] : [[1, '5.00']]) as [$month, $amount]) {
            $movement = new Transactions(['household_id' => $user->household_id, 'category_id' => $category->id, 'subcategory_id' => $child->id,
                'type' => 'expense', 'amount' => $amount, 'transaction_date' => sprintf('2022-%02d-01', $month),
                'description' => 'SIP046 synthetic baseline', 'source' => 'manual', 'created_by' => $user->id]);
            $movement->save(false);
        }
    }
});
echo "Grid demo seeded.\n";
