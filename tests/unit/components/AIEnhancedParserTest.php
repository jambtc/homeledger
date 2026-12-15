<?php

namespace tests\unit\components;

use app\components\parsers\AIEnhancedParser;
use app\models\ImportedEmails;
use Codeception\Test\Unit;

class AIEnhancedParserTest extends Unit
{
    private ?string $oldLlmEnabled;
    private ?string $oldThreshold;

    protected function _before(): void
    {
        $this->oldLlmEnabled = getenv('HL_LLM_ENABLED') !== false ? getenv('HL_LLM_ENABLED') : null;
        $this->oldThreshold = getenv('HL_LLM_CONFIDENCE_THRESHOLD') !== false ? getenv('HL_LLM_CONFIDENCE_THRESHOLD') : null;
        putenv('HL_LLM_ENABLED=1');
        putenv('HL_LLM_CONFIDENCE_THRESHOLD=0.60');
    }

    protected function _after(): void
    {
        $this->oldLlmEnabled === null ? putenv('HL_LLM_ENABLED') : putenv('HL_LLM_ENABLED=' . $this->oldLlmEnabled);
        $this->oldThreshold === null ? putenv('HL_LLM_CONFIDENCE_THRESHOLD') : putenv('HL_LLM_CONFIDENCE_THRESHOLD=' . $this->oldThreshold);
    }

    public function testLlmFillsMerchantAndDescriptionWhenRegexIsWeak(): void
    {
        $email = $this->buildEmail('Operazione autorizzata carta. Importo 15,50 EUR in data 12/07/2026.');
        $parser = new FakeAIEnhancedParser(json_encode([
            'merchant' => 'BAR ROSSI',
            'description' => 'BAR ROSSI',
            'confidence' => 0.91,
        ]));

        $result = $parser->parse($email);

        $this->assertSame(15.50, $result['amount']);
        $this->assertSame('2026-07-12', $result['date']);
        $this->assertSame('BAR ROSSI', $result['merchant']);
        $this->assertSame('BAR ROSSI', $result['description']);

        $raw = json_decode($result['raw_extract'], true);
        $this->assertSame('BAR ROSSI', $raw['llm_extraction']['merchant']);
        $this->assertSame(0.91, $raw['llm_extraction']['confidence']);
    }

    public function testLlmDoesNotOverrideStrongRegexMerchant(): void
    {
        $email = $this->buildEmail("53,31 euro\nSUPERMERCATO ESEMPIO\n11/07/2026, 18:32:55");
        $parser = new FakeAIEnhancedParser(json_encode([
            'merchant' => 'WRONG MERCHANT',
            'description' => 'WRONG MERCHANT',
            'confidence' => 0.95,
        ]));

        $result = $parser->parse($email);

        $this->assertSame('SUPERMERCATO ESEMPIO', $result['merchant']);
        $this->assertStringContainsString('SUPERMERCATO ESEMPIO', $result['description']);
    }

    public function testLlmResolvesUncertainDirectionWithStrongMerchant(): void
    {
        $email = $this->buildEmail('Importo 50,00 EUR presso AZIENDA ROSSI in data 12/07/2026.');
        $parser = new FakeAIEnhancedParser(json_encode([
            'transaction_type' => 'income', 'merchant' => 'WRONG MERCHANT', 'confidence' => 0.95,
        ]));
        $result = $parser->parse($email);
        $this->assertSame('income', $result['type']);
        $this->assertSame('AZIENDA ROSSI', $result['merchant']);
        $this->assertSame('llm', json_decode($result['raw_extract'], true)['transaction_type_source']);
    }

    public function testLlmCannotReverseExplicitCredit(): void
    {
        $email = $this->buildEmail('Accredito di 50,00 EUR in data 12/07/2026.');
        $parser = new FakeAIEnhancedParser(json_encode([
            'transaction_type' => 'expense', 'merchant' => 'ROSSI', 'description' => 'ROSSI', 'confidence' => 0.95,
        ]));
        $result = $parser->parse($email);
        $this->assertSame('income', $result['type']);
        $this->assertSame('explicit', json_decode($result['raw_extract'], true)['transaction_type_source']);
    }

    /** @dataProvider invalidAiDirections */
    public function testInvalidOrLowConfidenceAiTypeIsIgnored(string $type, float $confidence): void
    {
        $email = $this->buildEmail('Operazione di 50,00 EUR.');
        $result = (new FakeAIEnhancedParser(json_encode([
            'transaction_type' => $type, 'confidence' => $confidence,
        ])))->parse($email);
        $this->assertSame('expense', $result['type']);
        $this->assertSame('default', json_decode($result['raw_extract'], true)['transaction_type_source']);
    }

    public function invalidAiDirections(): array
    {
        return [['income', 0.1], ['invalid', 0.95]];
    }

    public function testSentenceIsNotAcceptedAsMerchant(): void
    {
        $email = $this->buildEmail('Operazione di 50,00 EUR.');
        $expected = (new FakeAIEnhancedParser('{}'))->parse($email)['merchant'];
        $result = (new FakeAIEnhancedParser(json_encode([
            'transaction_type' => 'expense', 'merchant' => 'edicole, bar convenzionati e ricevitorie oppure negli uffici postali',
            'description' => 'Bolletta', 'confidence' => 0.9,
        ])))->parse($email);
        $this->assertSame($expected, $result['merchant']);
        $this->assertSame('llm', json_decode($result['raw_extract'], true)['transaction_type_source']);
    }

    public function testCutAnswerIsDiscarded(): void
    {
        $email = $this->buildEmail('Operazione di 50,00 EUR.');
        $result = (new FakeAIEnhancedParser('{"transaction_type": "income", "merchant": "ROS'))->parse($email);
        $this->assertSame('expense', $result['type']);
        $this->assertStringNotContainsString('transaction_type', $result['description']);
        $this->assertArrayNotHasKey('llm_extraction', json_decode($result['raw_extract'], true));
    }

    public function testModelReceivesTheTextWithoutStylesheet(): void
    {
        $email = $this->buildEmail('', '<html><head><title>Bank</title><style type="text/css">' . str_repeat('.cell{width:50%;} ', 100)
            . '</style></head><body><p>Importo 50,00 EUR</p><p>Beneficiario: AZIENDA ROSSI</p></body></html>');
        $parser = new FakeAIEnhancedParser('{}');
        $parser->parse($email);
        $this->assertSame('Operazione autorizzata Importo 50,00 EUR Beneficiario: AZIENDA ROSSI', $parser->received);
    }

    private function buildEmail(string $body, ?string $html = null): ImportedEmails
    {
        $email = new ImportedEmails();
        $attributes = new \ReflectionProperty(\yii\db\BaseActiveRecord::class, '_attributes');
        $attributes->setAccessible(true);
        $attributes->setValue($email, [
            'from_email' => 'alerts@bank.example',
            'from_name' => 'Bank Alerts',
            'subject' => 'Operazione autorizzata',
            'body_text' => $body,
            'body_html' => $html,
            'received_at' => strtotime('2026-07-12 10:00:00') ?: time(),
        ]);

        return $email;
    }
}

class FakeAIEnhancedParser extends AIEnhancedParser
{
    public string $received = '';

    public function __construct(private readonly string $response)
    {
        parent::__construct();
    }

    protected function callOllama(string $model, string $bodyText, int $timeoutMs): ?string
    {
        $this->received = $bodyText;
        return $this->response;
    }
}
