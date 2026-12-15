<?php

declare(strict_types=1);

namespace app\components\parsers;

final class EmailHtml
{
    /**
     * Readable text of an HTML email. strip_tags() alone keeps the content of <style>, which in bank
     * emails filled most of the text given to the model.
     */
    public static function toText(string $html): string
    {
        $html = preg_replace('#<(style|script|title)\b[^>]*>.*?</\1\s*>#is', ' ', $html) ?? $html;
        // Block-level tags become newlines, or the words around them would be joined.
        $html = preg_replace('/<(?:li|p|br|div|td|tr|h[1-6])[^>]*>/i', "\n", $html) ?? $html;

        return strip_tags($html);
    }
}
