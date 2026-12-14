<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\HouseholdScopeTrait;
use app\components\languageSwitcher;
use Yii;
use yii\web\Controller;

class BaseController extends Controller
{
    use HouseholdScopeTrait;

    public function beforeAction($action): bool
    {
        (new languageSwitcher());
        return parent::beforeAction($action);
    }

    protected function denyAccess(): \yii\web\Response
    {
        if (!Yii::$app->user->isGuest) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Access denied!'));
        } else {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'You have to login.'));
        }
        return $this->redirect(['/site/index']);
    }
}
