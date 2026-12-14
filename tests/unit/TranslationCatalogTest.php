<?php

declare(strict_types=1);

class TranslationCatalogTest extends \Codeception\Test\Unit
{
    public function testApplicationCatalogsLoadAsArrays(): void
    {
        $files = glob(dirname(__DIR__, 2) . '/messages/*/app.php');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $catalog = require $file;
            $this->assertIsArray($catalog, $file);
        }
    }

    public function testEnglishEmailImportTranslationsLoad(): void
    {
        $catalog = require dirname(__DIR__, 2) . '/messages/en-US/app.php';
        $this->assertSame('Email Import', $catalog['Email Import']);
        $this->assertSame('Movement confirmed.', $catalog['Movement confirmed.']);
        $this->assertSame("@@9. Data Subject's Rights@@", $catalog['privacy.section9.title']);
    }

    public function testBalanceMessagesHaveItalianTranslationsWithEnglishKeys(): void
    {
        $catalog = require dirname(__DIR__, 2) . '/messages/it-IT/app.php';
        $messages = [
            'Invalid balance reference.' => 'Saldo di riferimento non valido.',
            'Account balance' => 'Saldo conto',
            'Account balance updated.' => 'Saldo conto aggiornato.',
            'Last update: {date}' => 'Ultimo aggiornamento: {date}',
            'Not set' => 'Non impostato',
        ];
        foreach ($messages as $source => $translation) {
            $this->assertSame($translation, $catalog[$source]);
            $this->assertArrayNotHasKey($translation, $catalog);
        }
    }
}
