<?php

declare(strict_types=1);

namespace app\components;

use Yii;

class PdfExtractor
{
    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB — skip oversized PDFs

    /**
     * Extract plain text from PDF binary content.
     * Tries pdftotext (poppler) first; falls back to smalot/pdfparser.
     * Returns empty string on failure.
     */
    public static function extract(string $pdfContent): string
    {
        if (strlen($pdfContent) > self::MAX_BYTES) {
            Yii::warning('[PdfExtractor] PDF too large, skipping.', __METHOD__);
            return '';
        }

        $text = self::viaPoppler($pdfContent);
        if ($text !== '') {
            return $text;
        }

        return self::viaSmalot($pdfContent);
    }

    private static function viaPoppler(string $pdfContent): string
    {
        if (!self::popplerAvailable()) {
            return '';
        }

        $tmp = tempnam(sys_get_temp_dir(), 'hl_pdf_');
        if ($tmp === false) {
            return '';
        }

        try {
            file_put_contents($tmp, $pdfContent);
            $cmd = 'pdftotext -enc UTF-8 -layout ' . escapeshellarg($tmp) . ' - 2>/dev/null';
            $output = shell_exec($cmd);
            return is_string($output) ? trim($output) : '';
        } finally {
            @unlink($tmp);
        }
    }

    private static function viaSmalot(string $pdfContent): string
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            return '';
        }

        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf    = $parser->parseContent($pdfContent);
            return trim($pdf->getText());
        } catch (\Throwable $e) {
            Yii::warning('[PdfExtractor] smalot error: ' . $e->getMessage(), __METHOD__);
            return '';
        }
    }

    private static function popplerAvailable(): bool
    {
        static $available = null;
        if ($available === null) {
            $available = (bool)shell_exec('which pdftotext 2>/dev/null');
        }
        return $available;
    }
}
