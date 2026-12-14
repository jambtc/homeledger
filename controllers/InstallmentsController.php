<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\InstallmentGeneratorService;
use app\models\BudgetCategories;
use app\models\InstallmentPlans;
use app\models\Transactions;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;

class InstallmentsController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'close' => ['POST'],
                    'generate' => ['POST'],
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
            ],
        ];
    }

    public function actionIndex(?string $status = null)
    {
        $household = $this->resolveCurrentHousehold();
        $query = InstallmentPlans::find()
            ->household((int)$household->id)
            ->with(['category', 'subcategory'])
            ->orderBy(['status' => SORT_ASC, 'start_date' => SORT_DESC]);

        if ($status !== null && isset(InstallmentPlans::getStatusOptions()[$status])) {
            $query->andWhere(['status' => $status]);
        }

        return $this->render('index', [
            'plans' => $query->all(),
            'currentStatus' => $status,
        ]);
    }

    public function actionView(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);

        $transactions = Transactions::find()
            ->where(['installment_plan_id' => $model->id, 'household_id' => (int)$household->id])
            ->orderBy(['transaction_date' => SORT_DESC])
            ->all();

        return $this->render('view', [
            'model' => $model,
            'transactions' => $transactions,
        ]);
    }

    public function actionCreate()
    {
        $household = $this->resolveCurrentHousehold();
        $model = new InstallmentPlans();
        $model->household_id = (int)$household->id;
        $model->status = InstallmentPlans::STATUS_ACTIVE;
        $model->day_of_month = 1;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->household_id = (int)$household->id;
            $model->created_by = Yii::$app->user->id !== null ? (int)Yii::$app->user->id : null;
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Installment plan created.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'categoryOptions' => $this->buildCategoryOptions((int)$household->id),
            'subcategoryMap' => $this->buildSubcategoryMap((int)$household->id),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->household_id = (int)$household->id;
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Installment plan updated.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'categoryOptions' => $this->buildCategoryOptions((int)$household->id),
            'subcategoryMap' => $this->buildSubcategoryMap((int)$household->id),
        ]);
    }

    public function actionClose(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        $model->status = InstallmentPlans::STATUS_CLOSED;
        $model->end_date = date('Y-m-d');
        $model->save(false);

        Yii::$app->session->setFlash('success', Yii::t('app', 'Installment plan closed.'));
        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionDelete(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);

        if ($model->getGeneratedCount() > 0) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Cannot delete a plan with generated movements. Close it instead.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Installment plan deleted.'));
        return $this->redirect(['index']);
    }

    public function actionGenerate(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);

        if (!$model->isActive()) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'This plan is closed.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $created = (new InstallmentGeneratorService())->generateForPlan(
            $model,
            Yii::$app->user->id !== null ? (int)Yii::$app->user->id : null
        );

        if ($created > 0) {
            Yii::$app->session->setFlash('success', Yii::t('app', '{count} movements generated.', ['count' => $created]));
        } else {
            Yii::$app->session->setFlash('info', Yii::t('app', 'No new movements to generate.'));
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    private function findModel(int $id, int $householdId): InstallmentPlans
    {
        return $this->findHouseholdModel(InstallmentPlans::class, $id, $householdId);
    }

    private function buildCategoryOptions(int $householdId): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'name'])
            ->where(['household_id' => $householdId, 'parent_id' => null, 'is_active' => 1])
            ->andWhere(['type' => [BudgetCategories::TYPE_EXPENSE, BudgetCategories::TYPE_BOTH]])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()->all();

        return ArrayHelper::map($rows, 'id', 'name');
    }

    private function buildSubcategoryMap(int $householdId): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'parent_id', 'name'])
            ->where(['household_id' => $householdId, 'is_active' => 1])
            ->andWhere(['is not', 'parent_id', null])
            ->andWhere(['type' => [BudgetCategories::TYPE_EXPENSE, BudgetCategories::TYPE_BOTH]])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()->all();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row['parent_id']][] = ['id' => (int)$row['id'], 'name' => (string)$row['name']];
        }
        return $grouped;
    }
}
