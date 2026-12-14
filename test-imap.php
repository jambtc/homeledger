<?php

// Legge le variabili dal .env nella root del progetto
$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val);
    }
}

$host       = $_ENV['IMAP_EMAIL_HOST']       ?? 'imap.gmail.com';
$port       = $_ENV['IMAP_EMAIL_PORT']       ?? '993';
$user       = $_ENV['IMAP_EMAIL_USER']       ?? '';
$pass       = $_ENV['IMAP_EMAIL_PASSWORD']   ?? '';
$enc        = $_ENV['IMAP_EMAIL_ENCRYPTION'] ?? 'ssl';
$mailbox    = $_ENV['IMAP_EMAIL_MAILBOX']    ?? 'INBOX';

if (!$user || !$pass) {
    echo "ERRORE: IMAP_EMAIL_USER o IMAP_EMAIL_PASSWORD non configurati nel .env\n";
    exit(1);
}

$flags  = $enc === 'ssl' ? '/ssl' : ($enc === 'tls' ? '/tls' : '');
$imapStr = "{{$host}:{$port}/imap{$flags}}{$mailbox}";

echo "Connessione a: $imapStr\n";
echo "Utente: $user\n";

$conn = @imap_open($imapStr, $user, $pass, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);

if (!$conn) {
    echo "ERRORE IMAP:\n";
    print_r(imap_errors());
    exit(1);
}

echo "CONNESSIONE OK\n";

$count = imap_num_msg($conn);
echo "Messaggi in inbox: $count\n";

$unseen = imap_search($conn, 'UNSEEN', SE_UID);
echo "Non letti: " . ($unseen ? count($unseen) : 0) . "\n";

imap_close($conn);
