<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\AccountBalanceService;
use app\models\forms\BalanceReferenceForm;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

class BalancesController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [
                ['actions' => ['update'], 'allow' => true, 'roles' => ['@'], 'matchCallback' => static fn() => Yii::$app->privilegeRole->can('householder')],
            ]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['update' => ['GET', 'POST']]],
        ];
    }

    public function actionUpdate()
    {
        $household = $this->resolveCurrentHousehold();
        $service = new AccountBalanceService();
        $summary = $service->summary((int)$household->id);
        $form = new BalanceReferenceForm(['amount' => $summary['amount']]);
        if ($this->request->isPost) {
            $data = $this->request->post($form->formName(), []);
            if (!is_array($data)) throw new \yii\web\BadRequestHttpException();
            $form->setAttributes($data);
            if ($form->validate()) {
                $service->saveReference((int)$household->id, (int)Yii::$app->user->id, $form);
                Yii::$app->session->setFlash('success', Yii::t('app', 'Account balance updated.'));
                return $this->redirect(['/site/dashboard']);
            }
        }
        return $this->render('update', compact('household', 'form', 'summary'));
    }
}
