<?php

declare(strict_types=1);

namespace app\components;

/**
 * Builds the Symfony Mailer DSN from the mail settings in config/secrets.php.
 *
 * Any SMTP relay works (for example smtp-relay.brevo.com:587 with STARTTLS):
 * the scheme comes from MAIL_SCHEME and defaults to "smtp".
 */
final class MailerDsn
{
    public static function build(array $secrets): string
    {
        $scheme = (string)($secrets['mail_scheme'] ?? 'smtp');
        if (!in_array($scheme, ['smtp', 'smtps'], true)) {
            $scheme = 'smtp';
        }

        $host = (string)($secrets['mail_host'] ?? 'default');
        $port = (int)($secrets['mail_port'] ?? 587);
        $user = (string)($secrets['mail_username'] ?? '');
        $pass = (string)($secrets['mail_password'] ?? '');

        $auth = $user === '' ? '' : rawurlencode($user) . ':' . rawurlencode($pass) . '@';

        return $scheme . '://' . $auth . $host . ':' . $port;
    }
}
