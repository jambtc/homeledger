<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\Crypt;
use app\models\UserImapSettings;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;

class ImapSettingsController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'save' => ['POST'],
                    'test' => ['POST'],
                ],
            ],
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
                'denyCallback' => fn() => $this->denyAccess(),
            ],
        ];
    }

    public function actionIndex()
    {
        $userId = (int)Yii::$app->user->id;
        $model  = UserImapSettings::forUser($userId);

        return $this->render('index', ['model' => $model]);
    }

    public function actionSave()
    {
        $userId = (int)Yii::$app->user->id;
        $model  = UserImapSettings::forUser($userId);

        $post = Yii::$app->request->post('UserImapSettings', []);

        // Blank password = keep current
        if (($post['imap_password'] ?? '') === '' && $model->isConfigured()) {
            unset($post['imap_password']);
            $model->imap_password = $model->getOldAttribute('imap_password') ?? $model->imap_password;
        }

        if ($model->load(['UserImapSettings' => $post]) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'IMAP settings saved.'));
        } elseif (in_array(Crypt::unavailableMessage(), $model->getErrors('imap_password'), true)) {
            Yii::$app->session->setFlash('error', Crypt::unavailableMessage());
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Could not save IMAP settings.'));
        }

        return $this->redirect(['index']);
    }

    public function actionTest(): Response
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $userId = (int)Yii::$app->user->id;
        $saved  = UserImapSettings::forUser($userId);

        // Test with posted values (may differ from saved)
        $post = Yii::$app->request->post('UserImapSettings', []);
        if (!empty($post['imap_host'])) {
            $host    = $post['imap_host'];
            $port    = (int)($post['imap_port'] ?? 993);
            $user    = $post['imap_user'] ?? '';
            $pass    = ($post['imap_password'] ?? '') ?: $saved->getPassword();
            $enc     = $post['imap_encryption'] ?? 'ssl';
            $mailbox = $post['imap_mailbox'] ?? 'INBOX';
        } else {
            if (!$saved->isConfigured()) {
                return $this->asJson(['ok' => false, 'message' => Yii::t('app', 'IMAP not configured yet.')]);
            }
            $host    = $saved->imap_host;
            $port    = (int)$saved->imap_port;
            $user    = $saved->imap_user;
            $pass    = $saved->getPassword();
            $enc     = $saved->imap_encryption;
            $mailbox = $saved->imap_mailbox;
        }

        if (!$user || !$pass) {
            return $this->asJson(['ok' => false, 'message' => Yii::t('app', 'Username or password is empty.')]);
        }

        $flags   = $enc === 'ssl' ? '/ssl' : ($enc === 'tls' ? '/tls' : '');
        $imapStr = "{{$host}:{$port}/imap{$flags}}{$mailbox}";

        $conn = @imap_open($imapStr, $user, $pass, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);
        if (!$conn) {
            return $this->asJson(['ok' => false, 'message' => imap_last_error() ?: 'Unknown error']);
        }

        $check  = imap_check($conn);
        $unseen = imap_search($conn, 'UNSEEN', SE_UID);
        $total  = $check ? (int)$check->Nmsgs : 0;
        $unread = $unseen ? count($unseen) : 0;
        imap_close($conn);

        return $this->asJson([
            'ok'      => true,
            'message' => Yii::t('app', 'Connection successful! {total} messages, {unread} unread.', [
                'total'  => $total,
                'unread' => $unread,
            ]),
        ]);
    }
}
