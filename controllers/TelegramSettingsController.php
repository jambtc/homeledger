<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\Crypt;
use app\components\TelegramBot;
use app\models\Users;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;

class TelegramSettingsController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'save' => ['POST'],
                    'verify' => ['POST'],
                    'link-start' => ['POST'],
                    'link-confirm' => ['POST'],
                    'test' => ['POST'],
                    'clear' => ['POST'],
                    'toggle' => ['POST'],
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
        $model = $this->currentUser();
        return $this->render('index', ['model' => $model]);
    }

    public function actionSave(): Response
    {
        $model  = $this->currentUser();
        $token  = $this->postedToken();
        $chatId = trim((string)Yii::$app->request->post('telegram_chat_id', ''));

        // Blank token = keep the saved one (it is never sent back to the page)
        if (($token === '' && $model->getTelegramToken() === '') || $chatId === '') {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Bot token and Chat ID are required.'));
            return $this->redirect(['index']);
        }
        if ($token !== '' && !Crypt::isAvailable()) {
            Yii::$app->session->setFlash('error', Crypt::unavailableMessage());
            return $this->redirect(['index']);
        }

        if ($token !== '') {
            $model->telegram_bot_token = $token;
        }
        $model->telegram_chat_id   = $chatId;
        $model->telegram_enabled   = 1;
        if (!$model->validate(['telegram_bot_token', 'telegram_chat_id']) || !$model->save(false)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Could not save Telegram settings.'));
            return $this->redirect(['index']);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'Telegram configured.'));
        return $this->redirect(['index']);
    }

    public function actionVerify(): Response
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = $this->currentUser();
        $posted = $this->postedToken();
        $token = $posted !== '' ? $posted : $model->getTelegramToken();

        if ($token === '') {
            return $this->asJson(['ok' => false, 'error' => Yii::t('app', 'Bot token is required.')]);
        }
        if ($posted !== '' && !Crypt::isAvailable()) {
            return $this->asJson(['ok' => false, 'error' => Crypt::unavailableMessage()]);
        }

        $result = TelegramBot::verifyBot($token);
        if (($result['ok'] ?? false) === true && $posted !== '') {
            $model->telegram_bot_token = $posted;
            $model->save(false);
        }

        return $this->asJson($result);
    }

    public function actionLinkStart(): Response
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = $this->currentUser();
        $postedToken = $this->postedToken();
        $token = $postedToken !== '' ? $postedToken : $model->getTelegramToken();

        if ($token === '') {
            return $this->asJson(['ok' => false, 'error' => Yii::t('app', 'Verify bot first.')]);
        }
        if ($postedToken !== '' && !Crypt::isAvailable()) {
            return $this->asJson(['ok' => false, 'error' => Crypt::unavailableMessage()]);
        }

        $verify = TelegramBot::verifyBot($token);
        if (($verify['ok'] ?? false) !== true || empty($verify['username'])) {
            return $this->asJson(['ok' => false, 'error' => Yii::t('app', 'Bot is not valid.')]);
        }

        if ($postedToken !== '') {
            $model->telegram_bot_token = $postedToken;
            $model->save(false);
        }

        $data = TelegramBot::buildDeepLink((string)$verify['username'], (int)$model->id);
        return $this->asJson(['ok' => true] + $data);
    }

    public function actionLinkConfirm(): Response
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = $this->currentUser();
        $tokenHash = trim((string)Yii::$app->request->post('token_hash', ''));
        $token = $model->getTelegramToken();

        if ($token === '' || $tokenHash === '') {
            return $this->asJson(['found' => false, 'error' => Yii::t('app', 'Missing Telegram link data.')]);
        }

        $result = TelegramBot::findChatForTokenHash($token, $tokenHash);
        if (($result['found'] ?? false) === true && !empty($result['chat_id'])) {
            $model->telegram_chat_id = (string)$result['chat_id'];
            $model->telegram_enabled = 1;
            $model->save(false);
        }

        return $this->asJson($result);
    }

    public function actionTest(): Response
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = $this->currentUser();

        $token  = $this->postedToken() ?: $model->getTelegramToken();
        $chatId = trim((string)(Yii::$app->request->post('telegram_chat_id', '') ?: $model->telegram_chat_id));

        if ($token === '' || $chatId === '') {
            return $this->asJson(['ok' => false, 'message' => Yii::t('app', 'Bot token and Chat ID are required.')]);
        }

        $ok = TelegramBot::sendMessage($token, $chatId, '✅ HomeLedger: test notifica funzionante!');
        return $this->asJson([
            'ok'      => $ok,
            'message' => $ok
                ? Yii::t('app', 'Message sent successfully!')
                : Yii::t('app', 'Send failed — check token and Chat ID.'),
        ]);
    }

    public function actionClear(): Response
    {
        $this->currentUser()->clearTelegram();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Telegram removed.'));
        return $this->redirect(['index']);
    }

    public function actionToggle(): Response
    {
        $model = $this->currentUser();
        if ($model->isTelegramConfigured()) {
            $model->telegram_enabled = $model->telegram_enabled ? 0 : 1;
            $model->save(false);
        }
        return $this->redirect(['index']);
    }

    private function postedToken(): string
    {
        return trim((string)Yii::$app->request->post('telegram_bot_token', Yii::$app->request->post('token', '')));
    }

    private function currentUser(): Users
    {
        return Users::findOne(Yii::$app->user->id);
    }
}
