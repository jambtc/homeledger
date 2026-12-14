<?php

namespace app\components\parsers;

use app\models\ImportedEmails;

interface EmailParserInterface
{
    public function supports(ImportedEmails $email): bool;

    /**
     * @return array{type: string, amount: float|null, currency: string, date: string|null, description: string|null, merchant: string|null, raw_extract: string}
     */
    public function parse(ImportedEmails $email): array;
}
