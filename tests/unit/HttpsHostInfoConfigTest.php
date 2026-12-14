<?php

declare(strict_types=1);

class HttpsHostInfoConfigTest extends \Codeception\Test\Unit
{
    private $previous;

    protected function _before(): void
    {
        $this->previous = getenv('APP_BASE_URL');
    }

    protected function _after(): void
    {
        putenv($this->previous === false ? 'APP_BASE_URL' : 'APP_BASE_URL=' . $this->previous);
    }

    public function testHttpsBaseUrlForcesSchemeAndHost(): void
    {
        $this->assertSame('https://homeledger.example.test', $this->hostInfo('https://homeledger.example.test/'));
        $this->assertSame('https://example.test:8443', $this->hostInfo('https://example.test:8443/app'));
    }

    public function testHttpBaseUrlKeepsRequestHost(): void
    {
        $this->assertNull($this->hostInfo('http://localhost:30202'));
        $this->assertNull($this->hostInfo('not a url'));
    }

    private function hostInfo(string $baseUrl): ?string
    {
        putenv('APP_BASE_URL=' . $baseUrl);
        $config = require dirname(__DIR__, 2) . '/config/web.php';
        return $config['components']['request']['hostInfo'];
    }
}
