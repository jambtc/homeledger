<?php

namespace tests\unit\components;

use app\components\OllamaClient;
use Codeception\Test\Unit;

class OllamaClientTest extends Unit
{
    private string|false $previous;

    protected function _before(): void
    {
        $this->previous = getenv('HL_LLM_ENDPOINT');
    }

    protected function _after(): void
    {
        $this->previous === false ? putenv('HL_LLM_ENDPOINT') : putenv('HL_LLM_ENDPOINT=' . $this->previous);
    }

    public function testEndpointComesFromTheEnvironment(): void
    {
        putenv('HL_LLM_ENDPOINT=http://ai.example.test:11435/api/chat');
        $this->assertSame('http://ai.example.test:11435/api/chat', OllamaClient::endpoint());
        putenv('HL_LLM_ENDPOINT=');
        $this->assertSame(OllamaClient::DEFAULT_ENDPOINT, OllamaClient::endpoint());
    }

    public function testInvalidEndpointIsNeverCalled(): void
    {
        foreach (['file:///etc/passwd', 'gopher://ai.example.test/', 'ai.example.test:11435/api/chat', 'http://'] as $value) {
            putenv('HL_LLM_ENDPOINT=' . $value);
            $this->assertNull(OllamaClient::endpoint(), $value);
            $this->assertNull(OllamaClient::chat('model', 'system', 'user', 1000, 'json'), $value);
        }
    }

    public function testUnreachableServerGivesNoAnswer(): void
    {
        putenv('HL_LLM_ENDPOINT=http://127.0.0.1:9/api/chat');
        $this->assertNull(OllamaClient::chat('model', 'system', 'user', 1000, 'json'));
    }

    public function testRequestIsBoundedAndWithoutReasoning(): void
    {
        $request = OllamaClient::request('gemma', 'system', 'user', ['type' => 'object']);
        $this->assertFalse($request['think']);
        $this->assertFalse($request['stream']);
        $this->assertSame(['type' => 'object'], $request['format']);
        $this->assertSame(300, $request['options']['num_predict']);
        $this->assertSame(['system', 'user'], array_column($request['messages'], 'content'));
    }
}
