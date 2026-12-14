<?php
$secretsFile = __DIR__ . '/secrets.php';
$secrets = require (is_file($secretsFile) ? $secretsFile : __DIR__ . '/secrets.example.php');
$version = require __DIR__ . '/version.php';
$emailImportMarkSeen = $_ENV['HL_EMAIL_IMPORT_MARK_SEEN'] ?? getenv('HL_EMAIL_IMPORT_MARK_SEEN');
if ($emailImportMarkSeen === false || $emailImportMarkSeen === '') $emailImportMarkSeen = YII_ENV_DEV ? '0' : '1';

return [
    'bsVersion' => '5.x', // this will set globally `bsVersion` to Bootstrap 5.x for all Krajee Extensions
    'defaultTimeZone' => $secrets['defaultTimeZone'],
    'csrfParam' => $secrets['csrfParam'],
    'csrfCookieName' => $secrets['csrfCookieName'],
    'sessionName' => $secrets['sessionName'],
    'identityCookieName' => $secrets['identityCookieName'],
    'languageCookieName' => $secrets['languageCookieName'],
    'darkmodeCookieName' => $secrets['darkmodeCookieName'],
    'collapsedCookieName' => $secrets['collapsedCookieName'],
    'localTimeZone' => $secrets['localTimeZone'],
    'hostname' => $secrets['hostname'],

    /**
     * parametri console x docker
     */
    'consoleWebroot' => $secrets['consoleWebroot'],
    
    /**
     * IMPORTANTE PER LA CONSOLE DEI MESSAGGI PUSH
     */
    'baseUrl' => $secrets['baseUrl'],

    /**
     * parametri invio email
     */
    'webapp_mail' => $secrets['mail_username'],
    'supportEmail' => $secrets['mail_support'],
    'pdo_mail_name' => $secrets['pdo_mail_name'],

    /**
     * Parametrizzazione società 
     */
    'webapp_link' => $secrets['webapp_link'],
    'webapp_society' => $secrets['webapp_society'],
    'website' => $secrets['webapp_link'],
    'company' => $secrets['webapp_society'],
    'adminPhone' => $secrets['adminPhone'],

    /**
     * Parametrizzazione società di sviluppo (footer) 
     */
    'footer_society' => $secrets['footer_society'],
    'footer_link' => $secrets['footer_link'],


    /**
     * parametri applicazione
     */
    'version' => $version['version'],
    'logoApplicazione' => '/bundles/site/images/logo-homeledger.svg',
    'icon-framework' => 'fa',  // Font Awesome Icon framework

    /**
     * Set the nonce timeout for activate user
     */
    'nonce.timeout' => 24 * 60 * 60,
    /**
     * Self-registered accounts never activated are deleted after this many seconds (SIP-050)
     */
    'user.unactivatedTtl' => 48 * 60 * 60,

    /**
     * Set the password reset token expiration time.
     */
    'user.passwordResetTokenExpire' => 3600,
    'user.authTimeout' => 7776000,
    'user.passwordMinLength' => 8,

    /**
     * Set the list of usernames that we do not want to allow to users to take upon registration or profile change.
     */
    'user.spamNames' => 'admin|superadmin|creator|thecreator|username|administrator|root',

    'maxSizeUploadedFile' => 33554432, // 32 * 1024 * 1024 // dovrebbero essere 32MB
    'ext-files-ammessi-pdf' => '.pdf',
    'ext-files-ammessi-xls' => '.xls, .xlsx',  // fix #20
    'ext-files-ammessi-image' => '.jpeg, .tif, .jpg, .png, .webp',
    'ext-files-ammessi-video' => '.mp4, .avi, .mov, .mkv',
    'ext-files-ammessi-object' => '.obj',

    // 'ext-files-ammessi' => '.jpeg, .tif, .jpg, .png, .pdf, .doc, .docx, .csv, .xls, .xlsx, .ppt, .pptx, .txt, .zip, .rar',
    'ext-files-ammessi' => ' .jpeg, .tif, .jpg, .png, .pdf',

    /**
     * Set the secret for encrypt/decrypt
     * generated from: https://randomkeygen.com/
     */
    'secret_hash_key' => $secrets['secret_hash_key'],

   
   

   
    /**
     * PRIVACY SETTINGS
     */
    // Privacy notice URL (shared JamProjects page).
    'privacy' => $secrets['privacy'],

    'imap_host' => $secrets['imap_host'],
    'emailImportMarkSeen' => filter_var($emailImportMarkSeen, FILTER_VALIDATE_BOOLEAN),
    'imap_port' => $secrets['imap_port'],
    'imap_user' => $secrets['imap_user'],
    'imap_password' => $secrets['imap_password'],
    'imap_encryption' => $secrets['imap_encryption'],
    'imap_mailbox' => $secrets['imap_mailbox'],
];
