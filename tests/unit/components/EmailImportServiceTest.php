<?php

namespace tests\unit\components;

use app\components\EmailImportService;
use Codeception\Test\Unit;
use Yii;

class EmailImportServiceTest extends Unit
{
    public function testMarkSeenConfigurationDefaultsAndEnvironmentOverride(): void
    {
        $original = getenv('HL_EMAIL_IMPORT_MARK_SEEN');
        $hadEnv = array_key_exists('HL_EMAIL_IMPORT_MARK_SEEN', $_ENV);
        $originalEnv = $_ENV['HL_EMAIL_IMPORT_MARK_SEEN'] ?? null;
        try {
            unset($_ENV['HL_EMAIL_IMPORT_MARK_SEEN']);
            putenv('HL_EMAIL_IMPORT_MARK_SEEN');
            $params = require dirname(__DIR__, 3) . '/config/params.php';
            $this->assertSame(!YII_ENV_DEV, $params['emailImportMarkSeen']);
            putenv('HL_EMAIL_IMPORT_MARK_SEEN=0');
            $params = require dirname(__DIR__, 3) . '/config/params.php';
            $this->assertFalse($params['emailImportMarkSeen']);
            putenv('HL_EMAIL_IMPORT_MARK_SEEN=1');
            $params = require dirname(__DIR__, 3) . '/config/params.php';
            $this->assertTrue($params['emailImportMarkSeen']);
        } finally {
            $original === false ? putenv('HL_EMAIL_IMPORT_MARK_SEEN') : putenv('HL_EMAIL_IMPORT_MARK_SEEN=' . $original);
            if ($hadEnv) $_ENV['HL_EMAIL_IMPORT_MARK_SEEN'] = $originalEnv;
            else unset($_ENV['HL_EMAIL_IMPORT_MARK_SEEN']);
        }
    }

    public function testReadOnlyImportNeverSetsSeenFlag(): void
    {
        new \yii\console\Application(['id' => 'imap-policy-test', 'basePath' => dirname(__DIR__, 3), 'params' => ['emailImportMarkSeen' => false]]);
        try {
            $service = new EmailImportService();
            $flags = new \ReflectionMethod($service, 'imapOpenFlags');
            $flags->setAccessible(true);
            $this->assertSame(OP_READONLY, $flags->invoke($service));
            $mark = new \ReflectionMethod($service, 'markMessageSeen');
            $mark->setAccessible(true);
            // A native IMAP call with null would fail: the disabled path must not invoke it.
            $this->assertNull($mark->invoke($service, null, 123));
            Yii::$app->params['emailImportMarkSeen'] = true;
            $this->assertSame(0, $flags->invoke($service));
        } finally {
            \Yii::$app = null;
        }
    }

    public function testNormalizesLatin1TextPartToUtf8(): void
    {
        $service = new EmailImportService();
        $method = new \ReflectionMethod($service, 'normalizeTextPart');
        $method->setAccessible(true);

        $part = (object)[
            'parameters' => [
                (object)['attribute' => 'charset', 'value' => 'iso-8859-1'],
            ],
        ];
        $latin1 = iconv('UTF-8', 'ISO-8859-1', 'è tutto ok');

        $result = $method->invoke($service, $latin1, $part);

        $this->assertSame('è tutto ok', $result);
        $this->assertTrue(mb_check_encoding($result, 'UTF-8'));
    }

    public function testNormalizesWindows1252TextPartWithoutDeclaredCharset(): void
    {
        $service = new EmailImportService();
        $method = new \ReflectionMethod($service, 'normalizeTextPart');
        $method->setAccessible(true);

        $part = (object)[];
        $windows1252 = iconv('UTF-8', 'Windows-1252', 'l’importo è valido');

        $result = $method->invoke($service, $windows1252, $part);

        $this->assertSame('l’importo è valido', $result);
        $this->assertTrue(mb_check_encoding($result, 'UTF-8'));
    }
}
