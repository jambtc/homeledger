<?php

declare(strict_types=1);

use app\components\BudgetTemplateImportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BudgetTemplateImportServiceTest extends \Codeception\Test\Unit
{
    /** @var string[] */
    private array $tmpFiles = [];

    protected function _after()
    {
        foreach ($this->tmpFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    public function testParseForPreviewReadsXlsxTemplateAndKeepsDecimals(): void
    {
        $file = $this->createXlsxTemplate();
        $service = new BudgetTemplateImportService();

        $preview = $service->parseForPreview($file, [
            'category_id' => 0,
            'category_name' => 'Auto',
            'subcategory_id' => 0,
            'subcategory_name' => 'Telepass',
            'type' => 'expense',
        ]);

        $this->assertSame([], $preview['errors']);
        $this->assertSame(2, (int)$preview['summary']['rows_total']);
        $this->assertSame(2.4, (float)$preview['summary']['amount_total']);

        $first = $preview['rows'][0];
        $this->assertSame('2025-01-15', $first['transaction_date']);
        $this->assertSame(1.2, (float)$first['amount']);
        $this->assertSame('Telepass', $first['subcategory_label']);
    }

    public function testParseForPreviewReadsCsvTemplate(): void
    {
        $file = $this->createCsvTemplate();
        $service = new BudgetTemplateImportService();

        $preview = $service->parseForPreview($file, [
            'category_id' => 0,
            'category_name' => 'Casa',
            'subcategory_id' => 0,
            'subcategory_name' => 'Affitto',
            'type' => 'expense',
        ]);

        $this->assertSame([], $preview['errors']);
        $this->assertSame(1, (int)$preview['summary']['rows_total']);

        $row = $preview['rows'][0];
        $this->assertSame('2025-02-01', $row['transaction_date']);
        $this->assertSame(999.5, (float)$row['amount']);
        $this->assertSame('Affitto', $row['subcategory_label']);
    }

    private function createXlsxTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Movimenti');
        $sheet->setCellValue('A1', 'Data');
        $sheet->setCellValue('B1', 'Importo');
        $sheet->setCellValue('C1', 'Descrizione');
        $sheet->setCellValue('A2', '2025-01-15');
        $sheet->setCellValue('B2', '1,2');
        $sheet->setCellValue('C2', 'Pedaggio');
        $sheet->setCellValue('A3', '2025-01-16');
        $sheet->setCellValue('B3', '1.2');
        $sheet->setCellValue('C3', 'Telepass');

        $file = sys_get_temp_dir() . '/homeledger-template-' . uniqid('', true) . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($file);
        $this->tmpFiles[] = $file;

        return $file;
    }

    private function createCsvTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Data');
        $sheet->setCellValue('B1', 'Importo');
        $sheet->setCellValue('C1', 'Descrizione');
        $sheet->setCellValue('A2', '01/02/2025');
        $sheet->setCellValue('B2', '999,50');
        $sheet->setCellValue('C2', 'Affitto');

        $file = sys_get_temp_dir() . '/homeledger-template-' . uniqid('', true) . '.csv';
        $writer = new Csv($spreadsheet);
        $writer->setDelimiter(';');
        $writer->setUseBOM(true);
        $writer->save($file);
        $this->tmpFiles[] = $file;

        return $file;
    }
}
