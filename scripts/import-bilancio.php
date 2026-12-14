#!/usr/bin/env php
<?php
/**
 * One-time import of the personal "Bilancio.xlsx" workbook.
 *
 * Usage (inside docker container):
 *   docker compose exec php php scripts/import-bilancio.php /var/www/Bilancio.xlsx [--household=1] [--dry-run]
 *
 * First copy the file into the container volume:
 *   docker compose cp Bilancio.xlsx php:/var/www/Bilancio.xlsx
 *
 * The workbook must contain sheets named: Entrate, Auto, Figli, Rateizzi, Casa, Utenze, Immobile.
 * Each sheet has columns: Anno, Mese, then one column per subcategory, ending with Totale.
 * Sheet names are matched to budget_categories macro-categories by normalized name.
 * Column headers are matched to subcategories by fuzzy matching.
 *
 * This script is meant to be run ONCE on the VPS to seed historical data.
 * It can be safely deleted after use.
 */

declare(strict_types=1);

// Bootstrap Yii2 console app
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'dev');

$basePath = dirname(__DIR__);
require $basePath . '/vendor/autoload.php';
require $basePath . '/vendor/yiisoft/yii2/Yii.php';

$config = require $basePath . '/config/console.php';
$app = new yii\console\Application($config);

use app\models\BudgetCategories;
use app\models\Households;
use app\models\ImportRuns;
use app\models\Transactions;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use yii\helpers\Json;

// ── Parse CLI args ──────────────────────────────────────────────────────
$filePath = null;
$householdId = 1;
$dryRun = false;

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--household=')) {
        $householdId = (int)substr($arg, strlen('--household='));
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (!str_starts_with($arg, '-')) {
        $filePath = $arg;
    }
}

if ($filePath === null || !is_file($filePath)) {
    fwrite(STDERR, "Usage: php scripts/import-bilancio.php /path/to/Bilancio.xlsx [--household=1] [--dry-run]\n");
    exit(1);
}

$household = Households::findOne($householdId);
if ($household === null) {
    fwrite(STDERR, "Household #{$householdId} not found.\n");
    exit(1);
}

echo "=== Import Bilancio ===\n";
echo "File:      {$filePath}\n";
echo "Household: #{$householdId} ({$household->name})\n";
echo "Dry run:   " . ($dryRun ? 'YES' : 'NO') . "\n\n";

// ── Sheet → type mapping ────────────────────────────────────────────────
$sheetTypes = [
    'Entrate'  => Transactions::TYPE_INCOME,
    'Auto'     => Transactions::TYPE_EXPENSE,
    'Figli'    => Transactions::TYPE_EXPENSE,
    'Rateizzi' => Transactions::TYPE_EXPENSE,
    'Casa'     => Transactions::TYPE_EXPENSE,
    'Utenze'   => Transactions::TYPE_EXPENSE,
    'Immobile' => Transactions::TYPE_EXPENSE,
    'Trieste'  => Transactions::TYPE_EXPENSE,
];

// ── Read workbook headers to discover categories ────────────────────────
$reader = new Xlsx();
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);

echo "--- Auto-seed categories from workbook ---\n";
$sortOrder = 10;
foreach ($sheetTypes as $sheetName => $type) {
    $sheet = $spreadsheet->getSheetByName($sheetName);
    if ($sheet === null) continue;

    $maxRow = (int)$sheet->getHighestDataRow();
    $maxCol = Coordinate::columnIndexFromString((string)$sheet->getHighestDataColumn());
    [$headerRow, $yearCol, $monthCol, $dataCols] = detectHeaderColumns($sheet, $maxRow, $maxCol);
    if ($headerRow === null || empty($dataCols)) continue;

    $existing = BudgetCategories::find()->where([
        'household_id' => $householdId,
        'parent_id' => null,
        'slug' => \yii\helpers\Inflector::slug($sheetName),
    ])->one();

    if ($existing !== null) {
        echo "  EXISTS: {$sheetName} (id={$existing->id})\n";
    } else {
        if (!$dryRun) {
            $macro = new BudgetCategories();
            $macro->household_id = $householdId;
            $macro->parent_id = null;
            $macro->type = $type;
            $macro->name = $sheetName;
            $macro->slug = \yii\helpers\Inflector::slug($sheetName);
            $macro->sort_order = $sortOrder;
            $macro->is_active = 1;
            $macro->grid_visible = 1;
            $macro->save(false);
            echo "  CREATED macro: {$sheetName} (id={$macro->id})\n";
        } else {
            echo "  WOULD CREATE macro: {$sheetName}\n";
        }
    }
    $sortOrder += 10;

    $macroModel = BudgetCategories::find()->where([
        'household_id' => $householdId,
        'parent_id' => null,
        'slug' => \yii\helpers\Inflector::slug($sheetName),
    ])->one();

    if ($macroModel === null) continue;

    $subOrder = 10;
    foreach ($dataCols as $colHeader) {
        $subName = trim((string)$colHeader);
        $subSlug = \yii\helpers\Inflector::slug($subName);
        if ($subSlug === '' || in_array(normalizeKey($subName), ['totale', 'total'])) continue;

        $existingSub = BudgetCategories::find()->where([
            'household_id' => $householdId,
            'parent_id' => (int)$macroModel->id,
            'slug' => $subSlug,
        ])->one();

        if ($existingSub === null && !$dryRun) {
            $sub = new BudgetCategories();
            $sub->household_id = $householdId;
            $sub->parent_id = (int)$macroModel->id;
            $sub->type = $type;
            $sub->name = $subName;
            $sub->slug = $subSlug;
            $sub->sort_order = $subOrder;
            $sub->is_active = 1;
            $sub->grid_visible = 1;
            $sub->save(false);
            echo "    CREATED sub: {$subName} (id={$sub->id})\n";
        } elseif ($existingSub === null) {
            echo "    WOULD CREATE sub: {$subName}\n";
        }
        $subOrder += 10;
    }
}
echo "\n";

// ── Build category map from DB ──────────────────────────────────────────
$macros = BudgetCategories::find()
    ->household($householdId)
    ->andWhere(['parent_id' => null])
    ->orderBy(['sort_order' => SORT_ASC])
    ->asArray()->all();

$subcategories = BudgetCategories::find()
    ->household($householdId)
    ->andWhere(['is not', 'parent_id', null])
    ->orderBy(['sort_order' => SORT_ASC])
    ->asArray()->all();

$subsByParent = [];
foreach ($subcategories as $sc) {
    $subsByParent[(int)$sc['parent_id']][] = [
        'id' => (int)$sc['id'],
        'name' => (string)$sc['name'],
        'slug' => (string)$sc['slug'],
    ];
}

$macroByKey = [];
foreach ($macros as $m) {
    $macroByKey[normalizeKey((string)$m['name'])] = $m;
}

$sheetCategoryMap = [];
foreach (array_keys($sheetTypes) as $sheetName) {
    $macro = $macroByKey[normalizeKey($sheetName)] ?? null;
    if ($macro === null) {
        $sheetCategoryMap[$sheetName] = ['category_id' => null, 'category_name' => $sheetName, 'subcategories' => []];
        echo "  WARNING: No macro-category for sheet '{$sheetName}'\n";
        continue;
    }
    $macroId = (int)$macro['id'];
    $sheetCategoryMap[$sheetName] = [
        'category_id' => $macroId,
        'category_name' => (string)$macro['name'],
        'subcategories' => $subsByParent[$macroId] ?? [],
    ];
    echo "  Mapped: {$sheetName} → {$macro['name']} (id={$macroId}, " . count($subsByParent[$macroId] ?? []) . " subs)\n";
}
echo "\n";

// ── Parse rows ──────────────────────────────────────────────────────────
$allRows = [];
$warnings = [];

foreach ($sheetTypes as $sheetName => $type) {
    $sheet = $spreadsheet->getSheetByName($sheetName);
    if ($sheet === null) {
        echo "  SKIP: Sheet '{$sheetName}' not found\n";
        continue;
    }

    $maxRow = (int)$sheet->getHighestDataRow();
    $maxCol = Coordinate::columnIndexFromString((string)$sheet->getHighestDataColumn());
    [$headerRow, $yearCol, $monthCol, $dataCols] = detectHeaderColumns($sheet, $maxRow, $maxCol);

    if ($headerRow === null || $yearCol === null || empty($dataCols)) {
        echo "  ERROR: Cannot detect header in sheet '{$sheetName}'\n";
        continue;
    }

    $sheetRows = 0;
    $cat = $sheetCategoryMap[$sheetName] ?? null;

    for ($row = $headerRow + 1; $row <= $maxRow; $row++) {
        $year = normalizeYear(getCellValue($sheet, $yearCol, $row));
        if ($year === null) continue;

        $monthNumber = 1;
        $monthLabel = '';
        if ($monthCol !== null) {
            $mv = getCellValue($sheet, $monthCol, $row);
            $monthNumber = normalizeMonth($mv);
            if ($monthNumber === null) continue;
            $monthLabel = trim((string)$mv);
        }

        foreach ($dataCols as $col => $headerLabel) {
            $amount = normalizeAmount(getCellValue($sheet, (int)$col, $row));
            if ($amount === null || abs($amount) < 0.005) continue;

            $macroId = $cat['category_id'] ?? null;
            $subcategoryId = null;

            if ($cat !== null && !empty($cat['subcategories'])) {
                [$subcategoryId, $warn] = matchSubcategory((string)$headerLabel, $cat['subcategories']);
                if ($warn !== null && !in_array("{$sheetName}: {$warn}", $warnings, true)) {
                    $warnings[] = "{$sheetName}: {$warn}";
                }
            }

            $allRows[] = [
                'sheet' => $sheetName,
                'type' => $type,
                'transaction_date' => sprintf('%04d-%02d-01', $year, $monthNumber),
                'amount' => round(abs($amount), 2),
                'category_id' => $macroId,
                'subcategory_id' => $subcategoryId,
                'description' => trim("{$sheetName} / {$headerLabel} " . ($monthLabel ?: "M{$monthNumber}") . " {$year}"),
                'can_import' => $macroId !== null,
            ];
            $sheetRows++;
        }
    }

    echo "  Parsed: {$sheetName} → {$sheetRows} rows\n";
}

echo "\nTotal rows: " . count($allRows) . "\n";

if (!empty($warnings)) {
    echo "\nWarnings:\n";
    foreach ($warnings as $w) echo "  - {$w}\n";
}

$importable = array_filter($allRows, fn($r) => $r['can_import']);
echo "Importable: " . count($importable) . "\n";

if ($dryRun) {
    echo "\n--- DRY RUN: No data written ---\n";
    exit(0);
}

if (count($importable) === 0) {
    echo "\nNothing to import.\n";
    exit(0);
}

// ── Load existing keys for dedup ────────────────────────────────────────
$existingKeys = [];
$existingRows = Transactions::find()
    ->select(['type', 'transaction_date', 'amount', 'category_id', 'subcategory_id', 'description'])
    ->where(['household_id' => $householdId, 'source' => Transactions::SOURCE_IMPORT])
    ->asArray()->all();
foreach ($existingRows as $er) {
    $existingKeys[buildRowKey($er)] = true;
}

// ── Create import run ───────────────────────────────────────────────────
$sourceHash = hash_file('sha256', $filePath) ?: null;
$run = new ImportRuns();
$run->household_id = $householdId;
$run->import_format = 'legacy-workbook';
$run->source_filename = basename($filePath);
$run->source_hash = $sourceHash;
$run->storage_path = $filePath;
$run->file_size = (int)filesize($filePath);
$run->mime_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
$run->status = ImportRuns::STATUS_PREVIEW;
$run->rows_total = count($importable);
$run->started_at = time();
$run->created_at = time();
$run->save(false);

echo "\nImport run #{$run->id} created. Importing...\n";

// ── Import ──────────────────────────────────────────────────────────────
$created = 0;
$skipped = 0;
$errors = [];

$db = Yii::$app->db;
$tx = $db->beginTransaction();

try {
    foreach ($importable as $row) {
        $key = buildRowKey($row);
        if (isset($existingKeys[$key])) {
            $skipped++;
            continue;
        }

        $t = new Transactions();
        $t->household_id = $householdId;
        $t->type = (string)$row['type'];
        $t->transaction_date = (string)$row['transaction_date'];
        $t->amount = (float)$row['amount'];
        $t->category_id = (int)$row['category_id'];
        $t->subcategory_id = $row['subcategory_id'] !== null ? (int)$row['subcategory_id'] : null;
        $t->description = (string)$row['description'];
        $t->notes = 'Legacy workbook import';
        $t->source = Transactions::SOURCE_IMPORT;
        $t->import_run_id = (int)$run->id;

        if ($t->save()) {
            $created++;
            $existingKeys[$key] = true;
        } else {
            $skipped++;
            $errors[] = "{$row['sheet']} {$row['transaction_date']}: " . Json::encode($t->getFirstErrors());
        }
    }

    $run->rows_created = $created;
    $run->rows_skipped = $skipped;
    $run->completed_at = time();
    $run->status = empty($errors) ? ImportRuns::STATUS_IMPORTED : ImportRuns::STATUS_FAILED;
    $run->errors_json = Json::encode(['errors' => $errors], JSON_UNESCAPED_UNICODE);
    $run->save(false);

    $tx->commit();
} catch (\Throwable $e) {
    $tx->rollBack();
    fwrite(STDERR, "FATAL: {$e->getMessage()}\n");
    exit(1);
}

echo "\nDone! Created: {$created}, Skipped: {$skipped}, Errors: " . count($errors) . "\n";
if (!empty($errors)) {
    echo "\nErrors:\n";
    foreach (array_slice($errors, 0, 20) as $e) echo "  - {$e}\n";
    if (count($errors) > 20) echo "  ... and " . (count($errors) - 20) . " more\n";
}

exit(empty($errors) ? 0 : 1);


// ── Helper functions ────────────────────────────────────────────────────

function normalizeKey(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    if ($value === '') return '';
    $value = strtr($value, [
        'assicur.' => 'assicurazione', 'condom.' => 'condominio', 'condom ' => 'condominio ',
        'en.' => 'energia', 'i.n.p.d.a.p.' => 'inpdap', "piu'" => 'piu', "piu\u{2019}" => 'piu',
    ]);
    $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if ($t !== false) $value = $t;
    $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
    return trim(preg_replace('/\s+/', ' ', $value));
}

function normalizeYear($v): ?int
{
    if (is_int($v) || is_float($v)) { $y = (int)$v; return ($y >= 1900 && $y <= 2100) ? $y : null; }
    if (!is_string($v)) return null;
    return (preg_match('/\b(19|20)\d{2}\b/', $v, $m) === 1) ? (int)$m[0] : null;
}

function normalizeMonth($v): ?int
{
    if (is_int($v) || is_float($v)) { $m = (int)$v; return ($m >= 1 && $m <= 12) ? $m : null; }
    if (!is_string($v)) return null;
    $n = normalizeKey($v);
    if (preg_match('/^(1[0-2]|[1-9])$/', $n) === 1) return (int)$n;
    $map = ['gennaio'=>1,'gen'=>1,'febbraio'=>2,'feb'=>2,'marzo'=>3,'mar'=>3,'aprile'=>4,'apr'=>4,
        'maggio'=>5,'mag'=>5,'giugno'=>6,'giu'=>6,'luglio'=>7,'lug'=>7,'agosto'=>8,'ago'=>8,
        'settembre'=>9,'set'=>9,'ottobre'=>10,'ott'=>10,'novembre'=>11,'nov'=>11,'dicembre'=>12,'dic'=>12];
    return $map[$n] ?? null;
}

function normalizeAmount($v): ?float
{
    if (is_int($v) || is_float($v)) return (float)$v;
    if (!is_string($v)) return null;
    $c = str_replace(["\xc2\xa0", ' '], '', trim($v));
    if ($c === '') return null;
    $c = str_replace('.', '', $c);
    $c = str_replace(',', '.', $c);
    $c = preg_replace('/[^0-9.\-]/', '', $c);
    return ($c !== '' && $c !== '-' && is_numeric($c)) ? (float)$c : null;
}

function matchSubcategory(string $header, array $subs): array
{
    $nh = normalizeKey($header);
    if ($nh === '') return [null, null];
    $bestId = null; $bestScore = -1;
    foreach ($subs as $s) {
        foreach ([normalizeKey($s['name']), normalizeKey(str_replace('-', ' ', $s['slug']))] as $c) {
            if ($c === '') continue;
            $score = 0;
            if ($c === $nh) $score = 100;
            elseif (str_contains($c, $nh) || str_contains($nh, $c)) $score = 80 + min(15, strlen($c));
            else { similar_text($c, $nh, $pct); if ($pct >= 70) $score = (int)$pct; }
            if ($score > $bestScore) { $bestScore = $score; $bestId = (int)$s['id']; }
        }
    }
    return ($bestId !== null && $bestScore >= 72) ? [$bestId, null] : [null, "Unmapped column: {$header}"];
}

function detectHeaderColumns($sheet, int $maxRow, int $maxCol): array
{
    $best = null;
    for ($row = 1; $row <= min($maxRow, 120); $row++) {
        for ($col = 1; $col <= $maxCol; $col++) {
            if (normalizeKey((string)getCellValue($sheet, $col, $row)) !== 'anno') continue;
            $monthCol = null;
            for ($sc = 1; $sc <= $maxCol; $sc++) {
                if (normalizeKey((string)getCellValue($sheet, $sc, $row)) === 'mese') { $monthCol = $sc; break; }
            }
            $start = $monthCol !== null ? ($monthCol + 1) : ($col + 1);
            $dataCols = [];
            for ($sc = $start; $sc <= $maxCol; $sc++) {
                $raw = trim((string)getCellValue($sheet, $sc, $row));
                if ($raw === '') continue;
                $nk = normalizeKey($raw);
                if ($nk === 'totale' || $nk === 'total') break;
                $dataCols[$sc] = $raw;
            }
            if (empty($dataCols)) continue;
            $score = $monthCol !== null ? 2 : 1;
            if ($best === null || $score > $best['score']) {
                $best = ['score' => $score, 'row' => $row, 'yearCol' => $col, 'monthCol' => $monthCol, 'dataCols' => $dataCols];
            }
        }
    }
    return $best ? [(int)$best['row'], (int)$best['yearCol'], $best['monthCol'] !== null ? (int)$best['monthCol'] : null, $best['dataCols']] : [null, null, null, []];
}

function getCellValue($sheet, int $col, int $row)
{
    $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($col) . $row);
    $v = $cell->getValue();
    if (is_string($v) && $v !== '' && str_starts_with($v, '=')) {
        try { return $cell->getCalculatedValue(); } catch (\Throwable $e) { return null; }
    }
    return $v;
}

function buildRowKey(array $r): string
{
    return implode('|', [
        (string)($r['type'] ?? ''),
        (string)($r['transaction_date'] ?? ''),
        number_format((float)($r['amount'] ?? 0), 2, '.', ''),
        (string)((int)($r['category_id'] ?? 0)),
        (string)(($r['subcategory_id'] ?? null) !== null ? (int)$r['subcategory_id'] : 0),
        trim((string)($r['description'] ?? '')),
    ]);
}
