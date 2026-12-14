<?php

declare(strict_types=1);

use app\models\BudgetCategories;
use app\models\Households;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Roles;
use app\models\Transactions;
use app\models\Users;

defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_DEBUG') or define('YII_DEBUG', false);
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';
new yii\console\Application(require $root . '/config/console.php');
if (getenv('HOMELEDGER_E2E_SEED') !== '1' || !preg_match('/dbname=homeledger_sip41(?:;|$)/', Yii::$app->db->dsn)) {
    throw new RuntimeException('This fixture requires the isolated homeledger_sip41 database and explicit seed flag.');
}
if (Users::find()->where(['username' => 'theme-demo@example.test'])->exists()) {
    echo "Theme demo already seeded.\n";
    exit(0);
}
$household = new Households(['name' => 'Tabler preview', 'currency' => 'EUR', 'fiscal_year_start_month' => 1]);
$household->save(false);
$user = new Users([
    'username' => 'theme-demo@example.test', 'email' => 'theme-demo@example.test',
    'first_name' => 'Theme', 'last_name' => 'Demo', 'is_active' => 1,
    'role_id' => Roles::find()->where(['level' => 50])->select('id')->scalar(),
    'household_id' => $household->id, 'created_at' => time(),
]);
$user->setPassword('Tabler41-Test-2026');
$user->generateAuthKey();
$user->save(false);
$category = new BudgetCategories([
    'household_id' => $household->id, 'name' => 'Casa', 'slug' => 'demo-casa',
    'type' => 'expense', 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 10,
]);
$category->save(false);
$subcategory = new BudgetCategories([
    'household_id' => $household->id, 'parent_id' => $category->id, 'name' => 'Utenze',
    'slug' => 'demo-utenze', 'type' => 'expense', 'is_active' => 1, 'grid_visible' => 1, 'sort_order' => 10,
]);
$subcategory->save(false);
for ($index = 1; $index <= 65; $index++) {
    $movement = new Transactions([
        'household_id' => $household->id, 'type' => 'expense', 'transaction_date' => '2026-11-04',
        'amount' => 10 + $index, 'category_id' => $category->id, 'subcategory_id' => $subcategory->id,
        'description' => 'Movimento dimostrativo ' . $index, 'source' => 'manual', 'created_by' => $user->id,
    ]);
    $movement->save(false);
}
$email = new ImportedEmails([
    'household_id' => $household->id, 'message_id' => 'tabler-demo', 'from_email' => 'demo@example.test',
    'subject' => 'Fattura dimostrativa', 'body_text' => 'Fattura di prova: 46,00 EUR.',
    'received_at' => time(), 'status' => ImportedEmails::STATUS_PARSED,
]);
$email->save(false);
$draft = new ImportedTransactions([
    'household_id' => $household->id, 'imported_email_id' => $email->id,
    'transaction_type' => 'expense', 'transaction_date' => '2026-11-05', 'amount' => '46.00',
    'currency' => 'EUR', 'description' => 'Fattura dimostrativa', 'merchant' => 'Demo',
    'category_id' => $category->id, 'subcategory_id' => $subcategory->id, 'status' => ImportedTransactions::STATUS_TO_REVIEW,
]);
$draft->save(false);
echo "Theme demo seeded: theme-demo@example.test / Tabler41-Test-2026\n";
