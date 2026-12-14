<?php

declare(strict_types=1);

use app\components\MailerDsn;

class MailerDsnTest extends \Codeception\Test\Unit
{
    public function testBuildsSmtpRelayDsnWithEncodedCredentials(): void
    {
        $dsn = MailerDsn::build([
            'mail_scheme' => 'smtp',
            'mail_host' => 'smtp-relay.example.test',
            'mail_port' => '587',
            'mail_username' => 'login@relay.example.test',
            'mail_password' => 'p@ss:w/rd',
        ]);

        $this->assertSame('smtp://login%40relay.example.test:p%40ss%3Aw%2Frd@smtp-relay.example.test:587', $dsn);
    }

    public function testDefaultsToSmtpAndIgnoresUnknownSchemes(): void
    {
        $this->assertStringStartsWith('smtp://', MailerDsn::build(['mail_host' => 'h', 'mail_port' => 25]));
        $this->assertStringStartsWith('smtp://', MailerDsn::build(['mail_scheme' => 'ses+smtps', 'mail_host' => 'h']));
        $this->assertSame('smtps://h:465', MailerDsn::build(['mail_scheme' => 'smtps', 'mail_host' => 'h', 'mail_port' => 465]));
    }

    public function testOmitsCredentialsWhenUsernameIsEmpty(): void
    {
        $this->assertSame('smtp://localhost:1025', MailerDsn::build(['mail_host' => 'localhost', 'mail_port' => 1025]));
    }
}
