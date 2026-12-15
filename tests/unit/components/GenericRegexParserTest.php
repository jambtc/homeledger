<?php

namespace tests\unit\components;

use app\components\parsers\GenericRegexParser;
use app\models\ImportedEmails;
use Codeception\Test\Unit;

class GenericRegexParserTest extends Unit
{
    public function testPaymentEvidence(): void
    {
        foreach ([
            ['Invio fattura', 'Totale a versare 46,00 EUR', 'due'],
            ['Bolletta', 'Pagamento programmato per domani', 'due'],
            ['Fattura', 'Inviare la ricevuta di pagamento.', 'due'],
            ['Bolletta', 'Se hai pagato, ignora questo avviso', 'due'],
            ['Notifica', 'Non hai pagato la bolletta', 'due'],
            ['Notifica', 'Hai pagato 46,00 EUR', 'paid'],
            ['Ricevuta di pagamento', 'Fattura 123', 'paid'],
            ['Notifica', 'Ti sono stati addebitati 46,00 EUR', 'paid'],
            ['Bonifico eseguito', 'Importo 46,00 EUR', 'paid'],
            ['Ricevuta di bonifico', 'Importo 46,00 EUR', 'paid'],
            ['Notifica', 'In allegato la ricevuta del bonifico SEPA.', 'paid'],
            ['Contabile bonifico', 'Importo 46,00 EUR', 'paid'],
            ['Fattura', 'Invia la ricevuta di bonifico.', 'due'],
            ['Ricevuta bonifico', 'Bonifico programmato', null],
            ['Ricevuta bonifico', 'Bonifico non eseguito', null],
            ['Notifica', 'Operazione autorizzata', null],
            ['Ricevuta di pagamento', 'Pagamento rifiutato', null],
            ['Payment confirmation', 'Payment failed', null],
            ['Notifica', 'Pagamento non eseguito', null],
            ['Notifica', 'Importo 46,00 EUR', null],
        ] as [$subject, $body, $expected]) {
            $email = $this->buildEmail($body, 'alerts@example.test', 'Bank');
            $email->subject = $subject;
            $data = (new GenericRegexParser())->parse($email);
            $this->assertSame($expected, json_decode($data['raw_extract'], true)['payment_evidence'], $body);
        }
    }

    /** @dataProvider transactionDirections */
    public function testDetectsDirection(string $subject, string $body, ?string $expected): void
    {
        $email = $this->buildEmail($body, 'alerts@provider.example', 'Bank');
        $email->subject = $subject;
        $result = (new GenericRegexParser())->parse($email);
        $this->assertSame($expected ?? 'expense', $result['type']);
        $raw = json_decode($result['raw_extract'], true);
        $this->assertSame($expected === null ? 'default' : 'explicit', $raw['transaction_type_source']);
    }

    public function transactionDirections(): array
    {
        return [
            ['Accredito bonifico', 'Importo 1.200,00 EUR in data 08/10/2026.', 'income'],
            ['Notifica', 'Ti sono stati accreditati 250,00 euro sul conto.', 'income'],
            ['Notifica', 'Bonifico in entrata: 320,00 EUR.', 'income'],
            ['Notifica', 'Hai ricevuto un pagamento di 45,00 EUR.', 'income'],
            ['Payment received', 'Amount 100.00 EUR.', 'income'],
            ['Notifica', 'Refund received: 25.00 EUR.', 'income'],
            ['Notifica', 'Rimborso accreditato sulla carta di credito: 35,00 EUR.', 'income'],
            ['Pagamento carta di credito', 'Importo 46,00 EUR.', 'expense'],
            ['Notifica', 'Bonifico disposto di 46,00 EUR.', 'expense'],
            ['Notifica', 'Ti sono stati addebitati 20,00 EUR.', 'expense'],
            ['Outgoing transfer', 'Amount 100.00 EUR.', 'expense'],
            ['Mancato accredito', 'Non abbiamo accreditato 20,00 EUR.', null],
            ['Notifica', 'Accredito annullato: 20,00 EUR.', null],
            ['Notifica', 'Importo 20,00 EUR. Carte di credito disponibili.', null],
            ['Accredito', 'Addebito di 20,00 EUR.', null],
            ['Notifica', 'Accreditati 20,00 EUR. Se non riconosci questa operazione, contattaci.', 'income'],
            ['Notifica', 'Accredito previsto di 20,00 EUR.', null],
            ['Conferma bonifico', 'Hai richiesto un bonifico dal tuo Conto Corrente. Beneficiario: ROSSI Importo: 20,00€', 'expense'],
            ['Conferma bonifico istantaneo', 'È stato eseguito un bonifico istantaneo dal tuo Conto Corrente. Importo: 20 euro', 'expense'],
            ['Ricevuta bonifico ordinario', 'IMPORTO IN EURO 20,00 € DISPOSTO VIA Web DATI ORDINANTE Mario Rossi DATI BENEFICIARIO ROSSI', 'expense'],
            ['Contabile bonifico', 'CONTO CORRENTE DI ADDEBITO 123 VALUTA DI ADDEBITO 24/11/2026 VALUTA DI ACCREDITO 24/11/2026 IMPORTO IN EURO 20,00', 'expense'],
            ['Carta', "L'operazione è stata autorizzata: Carta di debito n. ***0000 20,00 euro NEGOZIO", 'expense'],
            ['Carta', 'Hai autorizzato un pagamento con la tua Carta di Debito. Importo: 20 euro', 'expense'],
            ['Bollettino', "Oggi e' stato eseguito il pagamento di un bollettino postale dal tuo Conto Corrente. Importo 20,00 euro", 'expense'],
            ['Notifica', 'Pagamento ricevuto di 20,00 EUR. Puoi disporre bonifici dal tuo conto.', 'income'],
            ['Carta', "L'operazione non è stata autorizzata: Carta di debito n. ***0000 20,00 euro NEGOZIO", null],
            ['Notifica', 'Non abbiamo eseguito il bonifico dal tuo conto di 20,00 EUR.', null],
            ['Conferma: accredito bonifico', "In data 09/10/2026 e' stato accreditato un bonifico di importo 50.00 euro sul tuo Conto Corrente.", 'income'],
        ];
    }

    public function testDetectsIncomeFromHtmlBody(): void
    {
        $email = $this->buildEmail('');
        $attributes = new \ReflectionProperty(\yii\db\BaseActiveRecord::class, '_attributes');
        $attributes->setAccessible(true);
        $attributes->setValue($email, array_merge($attributes->getValue($email), [
            'body_html' => '<p>Bonifico <strong>ricevuto</strong></p><p>Importo 150,00 EUR</p>',
        ]));
        $result = (new GenericRegexParser())->parse($email);
        $this->assertSame('income', $result['type']);
        $this->assertSame(150.00, $result['amount']);
    }
    public function testParsesDebitCardAuthorization(): void
    {
        $email = $this->buildEmail(<<<'TEXT'
Ciao Mario,

L'operazione è stata autorizzata:

Carta di debito n. ***0000
53,31 euro
SUPERMERCATO ESEMPIO CON CENTRO
11/07/2026, 18:32:55
TEXT);

        $result = (new GenericRegexParser())->parse($email);

        $this->assertSame(53.31, $result['amount']);
        $this->assertSame('2026-07-11', $result['date']);
        $this->assertSame('SUPERMERCATO ESEMPIO CON CENTRO', $result['merchant']);
        $this->assertStringContainsString('SUPERMERCATO ESEMPIO CON CENTRO', $result['description']);
    }

    public function testParsesCompactDebitCardAuthorization(): void
    {
        $email = $this->buildEmail(
            "L'operazione è stata autorizzata: Carta di debito n. ***0000 53,31 euro SUPERMERCATO ESEMPIO CON CENTRO 11/07/2026, 18:32:55"
        );

        $result = (new GenericRegexParser())->parse($email);

        $this->assertSame(53.31, $result['amount']);
        $this->assertSame('2026-07-11', $result['date']);
        $this->assertSame('SUPERMERCATO ESEMPIO CON CENTRO', $result['merchant']);
        $this->assertStringContainsString('SUPERMERCATO ESEMPIO CON CENTRO', $result['description']);
    }

    public function testParsesLabelledCardAuthorization(): void
    {
        foreach (["\n", ' '] as $separator) {
            $result = (new GenericRegexParser())->parse($this->buildEmail(implode($separator, [
                'hai autorizzato un pagamento con la tua Carta di Debito che termina con 0000:',
                'Importo: 96,2 euro', 'Esercente: 3 TRATTORIE  ESEMPIO', 'Data: 26/07/2026', 'Ora: 22:25:09',
            ])));
            $this->assertSame('expense', $result['type']);
            $this->assertSame(96.2, $result['amount']);
            $this->assertSame('2026-07-26', $result['date']);
            $this->assertSame('3 TRATTORIE ESEMPIO', $result['merchant']);
        }
    }

    public function testParsesPostePayAuthorization(): void
    {
        $email = $this->buildEmail(
            'Operazione con Carta Postepay Evolution ****1234 di 27,40 EUR presso FARMACIA ROSSI il 12/07/2026 alle 10:21.',
            'notifiche@poste.it',
            'Poste Italiane'
        );

        $result = (new GenericRegexParser())->parse($email);

        $this->assertSame(27.40, $result['amount']);
        $this->assertSame('2026-07-12', $result['date']);
        $this->assertSame('FARMACIA ROSSI', $result['merchant']);
    }

    public function testParsesMontepaschiAuthorization(): void
    {
        $email = $this->buildEmail(
            'Pagamento carta autorizzato: 15,99 € presso LIBRERIA CENTRALE in data 13/07/2026 ore 18:45.',
            'servizi@mps.it',
            'Banca Monte dei Paschi'
        );

        $result = (new GenericRegexParser())->parse($email);

        $this->assertSame(15.99, $result['amount']);
        $this->assertSame('2026-07-13', $result['date']);
        $this->assertSame('LIBRERIA CENTRALE', $result['merchant']);
    }

    public function testInvoiceTotalToPayWinsOverUnitPriceWithFourDecimals(): void
    {
        $email = $this->buildEmail(<<<'TEXT'
Prezzo unitario            Totale
€ 58,8235                  € 117,65

Pagamento: Bonifico        € 119,61
Bollo                      € 2,00
Totale a versare           € 122,00
TEXT);

        $result = (new GenericRegexParser())->parse($email);

        $this->assertSame(122.00, $result['amount']);
    }

    private function buildEmail(string $body, string $fromEmail = 'info@bank.example', string $fromName = 'Bank Alerts'): ImportedEmails
    {
        $email = new ImportedEmails();
        $attributes = new \ReflectionProperty(\yii\db\BaseActiveRecord::class, '_attributes');
        $attributes->setAccessible(true);
        $attributes->setValue($email, [
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'subject' => 'Operazione autorizzata',
            'body_text' => $body,
            'body_html' => null,
            'received_at' => strtotime('2026-07-11 16:33:31') ?: time(),
        ]);

        return $email;
    }
}
