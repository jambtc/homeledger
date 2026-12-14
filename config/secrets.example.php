<?php

$env = static function (string $key, $default = null) {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

return [
    'cookieValidationKey' => $env('COOKIE_VALIDATION_KEY', 'change-me-homeledger-cookie-key'),
    'csrfParam' => $env('APP_CSRF_PARAM', '_csrf_homeledger'),
    'csrfCookieName' => $env('APP_CSRF_COOKIE_NAME', '_csrf_homeledger'),
    'sessionName' => $env('APP_SESSION_NAME', 'homeledger-session'),
    'identityCookieName' => $env('APP_IDENTITY_COOKIE_NAME', '_identity_homeledger'),
    'languageCookieName' => $env('APP_LANGUAGE_COOKIE_NAME', 'homeledger-language'),
    'darkmodeCookieName' => $env('APP_DARKMODE_COOKIE_NAME', 'homeledger-darkmode'),
    'collapsedCookieName' => $env('APP_COLLAPSED_COOKIE_NAME', 'homeledger-collapsed'),
    'db_username' => $env('DB_USER', 'local_user'),
    'db_password' => $env('DB_PASSWORD', 'change_me'),
    'defaultTimeZone' => $env('APP_DEFAULT_TIMEZONE', 'Europe/Rome'),
    'localTimeZone' => $env('APP_LOCAL_TIMEZONE', 'Europe/Rome'),
    'hostname' => $env('APP_HOSTNAME', 'localhost'),
    'consoleWebroot' => $env('APP_CONSOLE_WEBROOT', '@app/web'),
    'baseUrl' => $env('APP_BASE_URL', 'http://localhost:30202'),
    'mail_username' => $env('MAIL_USERNAME', 'noreply@example.test'),
    'mail_password' => $env('MAIL_PASSWORD', ''),
    'mail_host' => $env('MAIL_HOST', 'default'),
    'mail_port' => $env('MAIL_PORT', '587'),
    'mail_support' => $env('MAIL_SUPPORT', 'support@example.test'),
    'useFileTransport' => filter_var($env('MAIL_USE_FILE_TRANSPORT', '1'), FILTER_VALIDATE_BOOLEAN),
    'pdo_mail_name' => $env('MAIL_FROM_NAME', 'HomeLedger'),
    'webapp_link' => $env('APP_LINK', 'http://localhost:30202'),
    'webapp_society' => $env('APP_SOCIETY', 'HomeLedger'),
    'adminPhone' => $env('APP_ADMIN_PHONE', ''),
    'footer_society' => $env('APP_FOOTER_SOCIETY', 'HomeLedger'),
    'footer_link' => $env('APP_FOOTER_LINK', 'http://localhost:30202'),
    'secret_hash_key' => $env('APP_SECRET_HASH_KEY', 'change-me-homeledger-hash-key'),
    'dpoEmail' => $env('APP_DPO_EMAIL', 'privacy@example.test'),
    'pecEmail' => $env('APP_PEC_EMAIL', 'pec@example.test'),
    'infoEmail' => $env('APP_INFO_EMAIL', 'info@example.test'),
    'privacy' => $env('APP_PRIVACY_URL', '#'),

    'imap_host' => $env('IMAP_EMAIL_HOST', 'imap.gmail.com'),
    'imap_port' => (int) $env('IMAP_EMAIL_PORT', '993'),
    'imap_user' => $env('IMAP_EMAIL_USER', ''),
    'imap_password' => $env('IMAP_EMAIL_PASSWORD', ''),
    'imap_encryption' => $env('IMAP_EMAIL_ENCRYPTION', 'ssl'),
    'imap_mailbox' => $env('IMAP_EMAIL_MAILBOX', 'INBOX'),
];
