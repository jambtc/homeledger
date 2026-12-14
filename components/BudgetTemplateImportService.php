<?php

declare(strict_types=1);

namespace app\components;

use app\models\BudgetCategories;
use app\models\ImportRuns;
use app\models\Transactions;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Yii;
use yii\helpers\Json;

class BudgetTemplateImportService
{
    public const FORMAT_KEY = ImportRuns::FORMAT_ROW_TEMPLATE;

    /**
     * @param array<string, mixed> $destination
     * @return array<string, mixed>
     */
    public function parseForPreview(string $filePath, array $destination): array
    {
        $errors = [];
        $warnings = [];

        if (!is_file($filePath) || !is_readable($filePath)) {
            return $this->emptyResult([
                Yii::t('app', 'Unable to read staged file.'),
            ]);
        }

        $categoryId = (int)($destination['category_id'] ?? 0);
        $categoryLabel = trim((string)($destination['category_name'] ?? ''));
        $categoryType = trim((string)($destination['type'] ?? ''));

        if ($categoryId <= 0 && $categoryLabel === '') {
            return $this->emptyResult([
                Yii::t('app', 'Select a macro area before upload.'),
            ]);
        }

        $category = null;
        if ($categoryId > 0) {
            $category = BudgetCategories::findOne($categoryId);
            if ($category !== null) {
                $categoryLabel = (string)$category->name;
                $categoryType = (string)$category->type;
            }
        }

        if ($categoryLabel === '') {
            $categoryLabel = Yii::t('app', 'Macro area');
        }

        $subcategoryId = isset($destination['subcategory_id']) && (int)$destination['subcategory_id'] > 0
            ? (int)$destination['subcategory_id']
            : null;
        $subcategoryLabel = trim((string)($destination['subcategory_name'] ?? ''));
        $subcategory = null;
        if ($subcategoryId !== null) {
            $subcategory = BudgetCategories::findOne($subcategoryId);
            if ($category !== null && ($subcategory === null || (int)$subcategory->parent_id !== (int)$category->id)) {
                return $this->emptyResult([
                    Yii::t('app', 'Selected subcategory does not belong to the chosen macro area.'),
                ]);
            }
            if ($subcategory !== null) {
                $subcategoryLabel = (string)$subcategory->name;
            }
        }

        try {
            [$rows, $headerRow] = $this->readTemplateRows($filePath);
        } catch (\Throwable $e) {
            return $this->emptyResult([
                Yii::t('app', 'Unable to read file: {message}', ['message' => $e->getMessage()]),
            ]);
        }

        if (empty($rows)) {
            return $this->emptyResult([
                Yii::t('app', 'No rows found in uploaded file.'),
            ]);
        }

        $type = $this->resolveTransactionType($categoryType);
        $rowsOut = [];
        $totalAmount = 0.0;

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $headerRow > 0 ? ($headerRow + 1 + $rowIndex) : ($rowIndex + 1);
            $dateValue = $this->normalizeDate($row['date'] ?? null);
            $amountValue = $this->normalizeAmount($row['amount'] ?? null);
            $description = $this->normalizeDescription($row['description'] ?? null);

            if ($dateValue === null && $amountValue === null && $description === null) {
                continue;
            }

            if ($dateValue === null || $amountValue === null) {
                $warnings[] = Yii::t('app', 'Row {row}: invalid date or amount, skipped.', [
                    'row' => $rowNumber,
                ]);
                continue;
            }

            $amountValue = round(abs($amountValue), 2);
            $rowsOut[] = [
                'row_number' => $rowNumber,
                'type' => $type,
                'transaction_date' => $dateValue,
                'amount' => $amountValue,
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'subcategory_id' => $subcategoryId,
                'description' => $description,
                'notes' => Yii::t('app', 'Imported from row template row {row}.', ['row' => $rowNumber]),
                'category_label' => $categoryLabel,
                'subcategory_label' => $subcategoryLabel,
                'can_import' => true,
            ];
            $totalAmount += $amountValue;
        }

        if (empty($rowsOut)) {
            return $this->emptyResult([
                Yii::t('app', 'No valid rows found in uploaded file.'),
            ], $warnings);
        }

        return [
            'rows' => $rowsOut,
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'summary' => [
                'rows_total' => count($rowsOut),
                'amount_total' => round($totalAmount, 2),
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'subcategory_id' => $subcategoryId,
                'category_label' => $categoryLabel,
                'subcategory_label' => $subcategoryLabel !== '' ? $subcategoryLabel : null,
                'type' => $type,
                'type_label' => Transactions::getTypeOptions()[$type] ?? $type,
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    public function importRows(ImportRuns $run, array $rows, int $householdId, ?int $userId): array
    {
        $created = 0;
        $skipped = 0;
        $errors = [];
        $existingKeys = $this->loadExistingImportKeys($householdId);

        $run->started_at = time();
        $run->rows_total = count($rows);
        $run->save(false);

        $db = Transactions::getDb();
        $tx = $db->beginTransaction();

        try {
            foreach ($rows as $row) {
                if (!(bool)($row['can_import'] ?? false)) {
                    $skipped++;
                    continue;
                }

                $rowKey = $this->buildRowKey($row);
                if (isset($existingKeys[$rowKey])) {
                    $skipped++;
                    continue;
                }

                $transaction = new Transactions();
                $transaction->household_id = $householdId;
                $transaction->type = (string)$row['type'];
                $transaction->transaction_date = (string)$row['transaction_date'];
                $transaction->amount = (float)$row['amount'];
                $transaction->category_id = (int)$row['category_id'];
                $transaction->subcategory_id = $row['subcategory_id'] !== null ? (int)$row['subcategory_id'] : null;
                $transaction->description = $this->normalizeDescription($row['description'] ?? null);
                $transaction->notes = isset($row['notes']) ? (string)$row['notes'] : null;
                $transaction->source = Transactions::SOURCE_IMPORT;
                $transaction->import_run_id = (int)$run->id;
                $transaction->created_by = $userId;

                if ($transaction->save()) {
                    $created++;
                    $existingKeys[$rowKey] = true;
                    continue;
                }

                $skipped++;
                $errors[] = Yii::t('app', 'Row import failed ({date}): {errors}', [
                    'date' => (string)($row['transaction_date'] ?? 'n/a'),
                    'errors' => Json::encode($transaction->getFirstErrors(), JSON_UNESCAPED_UNICODE),
                ]);
            }

            $run->rows_created = $created;
            $run->rows_skipped = $skipped;
            $run->completed_at = time();
            $run->status = empty($errors) ? ImportRuns::STATUS_IMPORTED : ImportRuns::STATUS_FAILED;
            $run->errors_json = Json::encode([
                'errors' => $errors,
            ], JSON_UNESCAPED_UNICODE);
            $run->save(false);

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            $errors[] = $e->getMessage();

            $run->rows_created = $created;
            $run->rows_skipped = $skipped;
            $run->completed_at = time();
            $run->status = ImportRuns::STATUS_FAILED;
            $run->errors_json = Json::encode([
                'errors' => $errors,
            ], JSON_UNESCAPED_UNICODE);
            $run->save(false);
        }

        return [
            'rows_created' => $created,
            'rows_skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return array{0:array<int,array<string,mixed>>,1:int}
     */
    private function readTemplateRows(string $filePath): array
    {
        $spreadsheet = $this->loadSpreadsheet($filePath);
        $sheet = $spreadsheet->getSheet(0);

        $highestRow = (int)$sheet->getHighestDataRow();
        $rows = [];
        $headerRow = 0;

        for ($row = 1; $row <= min($highestRow, 1); $row++) {
            $first = $this->normalizeHeaderLabel((string)$this->readCellValue($sheet, 'A', $row));
            $second = $this->normalizeHeaderLabel((string)$this->readCellValue($sheet, 'B', $row));
            $third = $this->normalizeHeaderLabel((string)$this->readCellValue($sheet, 'C', $row));
            if (($first === 'data' || $first === 'date') && ($second === 'importo' || $second === 'amount')) {
                $headerRow = $row;
                break;
            }
            if ($first === 'data' && $second === 'importo') {
                $headerRow = $row;
                break;
            }
            if ($first === 'date' && $second === 'amount') {
                $headerRow = $row;
                break;
            }
            if ($first === 'data' && ($second === '' || $second === 'descrizione' || $third === 'descrizione')) {
                $headerRow = $row;
                break;
            }
        }

        $startRow = $headerRow > 0 ? $headerRow + 1 : 1;
        for ($row = $startRow; $row <= $highestRow; $row++) {
            $rows[] = [
                'date' => $this->readCellValue($sheet, 'A', $row),
                'amount' => $this->readCellValue($sheet, 'B', $row),
                'description' => $this->readCellValue($sheet, 'C', $row),
            ];
        }

        return [$rows, $headerRow];
    }

    private function loadSpreadsheet(string $filePath): Spreadsheet
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if ($reader instanceof Csv) {
            $reader->setDelimiter($this->detectCsvDelimiter($filePath));
            $reader->setEnclosure('"');
            $reader->setInputEncoding('UTF-8');
        }

        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }

        return $reader->load($filePath);
    }

    private function detectCsvDelimiter(string $filePath): string
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            return ',';
        }

        $line = (string)fgets($handle);
        fclose($handle);

        $candidates = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($candidates);
        $delimiter = (string)array_key_first($candidates);

        return $delimiter !== '' ? $delimiter : ',';
    }

    private function readCellValue($sheet, string $column, int $row)
    {
        $cell = $sheet->getCell($column . $row);
        return $cell instanceof Cell ? $cell->getFormattedValue() : null;
    }

    private function normalizeHeaderLabel(string $value): string
    {
        $value = trim($this->toLower($value));
        if ($value === '') {
            return '';
        }

        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($transliterated !== false) {
            $value = $transliterated;
        }

        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        $value = trim((string)$value);
        $value = preg_replace('/\s+/', ' ', $value);

        return (string)$value;
    }

    private function normalizeDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_int($value) || is_float($value)) {
            $numeric = (float)$value;
            if ($numeric > 30000 && $numeric < 60000) {
                return ExcelDate::excelToDateTimeObject($numeric)->format('Y-m-d');
            }

            $asString = number_format($numeric, 0, '.', '');
            if (preg_match('/^\d{8}$/', $asString) === 1) {
                $parsed = \DateTimeImmutable::createFromFormat('!Ymd', $asString);
                if ($parsed instanceof \DateTimeImmutable) {
                    return $parsed->format('Y-m-d');
                }
            }
        }

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $numeric = (float)$value;
            if ($numeric > 30000 && $numeric < 60000) {
                return ExcelDate::excelToDateTimeObject($numeric)->format('Y-m-d');
            }
        }

        $formats = [
            'Y-m-d',
            'Y/m/d',
            'd/m/Y',
            'd-m-Y',
            'd.m.Y',
            'd/m/y',
            'd-m-y',
            'd.m.y',
            'm/d/Y',
        ];

        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($date instanceof \DateTimeImmutable) {
                $errors = \DateTimeImmutable::getLastErrors();
                if ($errors === false) {
                    $errors = ['warning_count' => 0, 'error_count' => 0];
                }
                if (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0) {
                    return $date->format('Y-m-d');
                }
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    private function normalizeAmount($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }

        if (!is_string($value)) {
            return null;
        }

        $clean = trim($value);
        if ($clean === '') {
            return null;
        }

        $clean = str_replace(["\xc2\xa0", ' '], '', $clean);
        $clean = preg_replace('/[^0-9,\.\-]/', '', $clean);
        $clean = (string)$clean;

        $hasComma = strpos($clean, ',') !== false;
        $hasDot = strpos($clean, '.') !== false;

        if ($hasComma && $hasDot) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($hasComma) {
            if (preg_match('/^\-?\d{1,3}(?:,\d{3})+$/', $clean) === 1) {
                $clean = str_replace(',', '', $clean);
            } else {
                $clean = str_replace(',', '.', $clean);
            }
        } elseif ($hasDot) {
            if (preg_match('/^\-?\d{1,3}(?:\.\d{3})+$/', $clean) === 1) {
                $clean = str_replace('.', '', $clean);
            }
        }

        if ($clean === '' || $clean === '-' || !is_numeric($clean)) {
            return null;
        }

        return (float)$clean;
    }

    private function normalizeDescription($value): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }

        $description = trim((string)$value);
        return $description === '' ? null : $description;
    }

    private function resolveTransactionType(string $categoryType): string
    {
        if ($categoryType === BudgetCategories::TYPE_INCOME) {
            return Transactions::TYPE_INCOME;
        }

        return Transactions::TYPE_EXPENSE;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function buildRowKey(array $row): string
    {
        return implode('|', [
            (string)($row['type'] ?? ''),
            (string)($row['transaction_date'] ?? ''),
            number_format((float)($row['amount'] ?? 0), 2, '.', ''),
            (string)((int)($row['category_id'] ?? 0)),
            (string)($row['subcategory_id'] !== null ? (int)$row['subcategory_id'] : 0),
            trim((string)($row['description'] ?? '')),
        ]);
    }

    /**
     * @return array<string, bool>
     */
    private function loadExistingImportKeys(int $householdId): array
    {
        $keys = [];

        $rows = Transactions::find()
            ->select(['type', 'transaction_date', 'amount', 'category_id', 'subcategory_id', 'description'])
            ->where([
                'household_id' => $householdId,
                'source' => Transactions::SOURCE_IMPORT,
            ])
            ->asArray()
            ->all();

        foreach ($rows as $row) {
            $keys[$this->buildRowKey($row)] = true;
        }

        return $keys;
    }

    /**
     * @param array<int, string> $errors
     * @param array<int, string> $warnings
     * @return array<string, mixed>
     */
    private function emptyResult(array $errors = [], array $warnings = []): array
    {
        return [
            'rows' => [],
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'summary' => [
                'rows_total' => 0,
                'amount_total' => 0.0,
                'category_id' => null,
                'subcategory_id' => null,
                'category_label' => null,
                'subcategory_label' => null,
                'type' => null,
                'type_label' => null,
            ],
        ];
    }

    private function toLower(string $value): string
    {
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($value, 'UTF-8');
        }

        return strtolower($value);
    }
}
