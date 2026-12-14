<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$baseUrlParts = parse_url((string)$secrets['baseUrl']);
$httpsHostInfo = ($baseUrlParts['scheme'] ?? '') === 'https' && !empty($baseUrlParts['host'])
    ? 'https://' . $baseUrlParts['host'] . (isset($baseUrlParts['port']) ? ':' . $baseUrlParts['port'] : '')
    : null;

$config = [
    'id' => 'homeledger',
    'name' => 'HomeLedger',
    'language' => 'it-IT', // Specifies which language the application is targeted to
    'basePath' => dirname(__DIR__),
    'bootstrap' => [
        'log',
        // 'languageSwitcher',
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'container' => [
        'definitions' => [
            \yii\widgets\LinkPager::class => \app\widgets\LinkPager::class,
            \yii\bootstrap5\LinkPager::class => \app\widgets\LinkPager::class,
            \yii\grid\GridView::class => [
                'class' => \yii\grid\GridView::class,
                'layout' => '{items}{summary}{pager}',
            ],
        ],
    ],
    'components' => [
        'formatter' => [
            'defaultTimeZone' => $params['defaultTimeZone'],
        ],
        'view' => [
            'class' => \app\components\PaginatedView::class,
            'theme' => [
                'pathMap' => [
                    '@app/views' => '@app/themes/app',
                ],
            ],
        ],
        'languageSwitcher' => [
            'class' => '@app/components/languageSwitcher',
        ],

        'i18n' => [
            'translations' => [
                'app*' => [
                    'class' => 'yii\i18n\PhpMessageSource',
                    'basePath' => '@app/messages',
                    'sourceLanguage' => 'en-US',
                    'fileMap' => [
                        'app' => 'app.php',
                        'app/error' => 'error.php',
                    ],
                ],
            ],
        ],
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => $secrets['cookieValidationKey'],
            'csrfParam' => $params['csrfParam'],
            'csrfCookie' => [
                'name' => $params['csrfCookieName'],
                'httpOnly' => true,
            ],
            'enableCookieValidation' => true,
            'enableCsrfValidation' => true,
            // HTTPS canonical URL (behind a TLS proxy): redirects and absolute URLs always use it,
            // whatever scheme/Host reach nginx. HTTP base URLs (local, CI) keep auto-detection.
            'hostInfo' => $httpsHostInfo,
            // nginx is bound to loopback and reached only through the reverse proxy on private
            // networks: trust their X-Forwarded-For so userIP is the visitor (sign-up limits, SIP-050).
            'trustedHosts' => [
                '127.0.0.0/8' => ['X-Forwarded-For'],
                '10.0.0.0/8' => ['X-Forwarded-For'],
                '172.16.0.0/12' => ['X-Forwarded-For'],
                '192.168.0.0/16' => ['X-Forwarded-For'],
            ],
        ],
        'language' => function () {
            return Yii::$app->request->cookies->getValue(Yii::$app->params['languageCookieName'], 'it-IT');
        },
        'session' => [
            'name' => $params['sessionName'],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        // useridentity RBAC Manager
        'user' => [
            'identityClass' => \app\models\Users::class,
            'enableAutoLogin' => true,
            'authTimeout' => 86400, // 1 gg
            'identityCookie' => ['name' => $params['identityCookieName'], 'httpOnly' => true],
        ],
        // 🔹 PrivilegeRole manager
        'privilegeRole' => [
            'class' => \app\rbac\PrivilegeRole::class,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => yii\log\FileTarget::class,
                    'logFile' => '@runtime/logs/app.log',
                    'levels' => ['info', 'error', 'warning'],
                    'categories' => ['custom-log'], // opzionale
                    'logVars' => [],
                ],
                [
                    // Application errors of every category. No request variables: they may hold passwords.
                    'class' => yii\log\FileTarget::class,
                    'logFile' => '@runtime/logs/error.log',
                    'levels' => ['error', 'warning'],
                    'except' => ['yii\web\HttpException:404', 'custom-log'],
                    'logVars' => [],
                ],
            ],
        ],
        
        // 'log' => [
        //     'traceLevel' => YII_DEBUG ? 3 : 0,
        //     'targets' => [
        //         [
        //             'class' => 'yii\log\FileTarget',
        //             'levels' => ['error', 'warning'],
        //         ],
        //     ],
        // ],
        'db' => $db,
        'assetManager' => [
            'appendTimestamp' => true,
            'bundles' => [
                \yii\bootstrap5\BootstrapAsset::class => ['class' => \app\assets\TablerAsset::class],
            ],
        ],
        'urlManager' => [
            'hostInfo' => $secrets['baseUrl'], // <-- forza l’host corretto per l'invio delle mail da container
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                // Regola per gestire i controller senza sottocartelle
                'api/v1/<controller:[\w-]+>/<action:[\w-]+>/<id:\d+>' => 'api/v1/<controller>/<action>',

                // Regola aggiuntiva per gestire i controller con sottocartelle
                'api/v1/<controller:[\w-]+>/<subcontroller:[\w-]+>/<action:[\w-]+>/<id:\d+>' => 'api/v1/<controller>/<subcontroller>/<action>',
            ],
        ],

        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'transport' => [
                'dsn' => \app\components\MailerDsn::build($secrets),
            ],
            'viewPath' => '@app/mail',
            // send all mails to a file by default. You have to set
            // 'useFileTransport' to false and configure transport
            // for the mailer to send real emails.
            'useFileTransport' => $secrets['useFileTransport'],
        ],
        // check autorizzazioni user
        'userAuthChecker' => [
            'class' => 'app\components\UserAuthorizationChecker',
        ],
    ],
    'modules' => [
        'gridview' => ['class' => 'kartik\grid\Module']
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],

        'generators' => [
            'crud' => [
                'class' => 'yii\gii\generators\crud\Generator',
            ],
        ]
    ];

    
}

return $config;
