<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\EmailImportService;
use app\models\BudgetCategories;
use app\models\ImportedEmails;
use app\models\ImportedTransactions;
use app\models\Transactions;
use app\models\search\EmailReconciliationSearch;
use app\models\search\ImportedTransactionsSearch;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

class EmailImportsController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'confirm' => ['POST'],
                    'reject' => ['POST'],
                    'delete' => ['POST'],
                    'delete-email' => ['POST'],
                    'associate' => ['GET'],
                    'link' => ['POST'],
                    'unlink' => ['POST'],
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

    public function actionIndex()
    {
        $household = $this->resolveCurrentHousehold();
        $hid = (int)$household->id;

        $searchModel = new ImportedTransactionsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $hid);

        $pendingCount = ImportedTransactions::find()
            ->household($hid)
            ->toReview()
            ->count();

        return $this->render('index', [
            'searchModel'         => $searchModel,
            'dataProvider'        => $dataProvider,
            'pendingCount'        => (int)$pendingCount,
            'categoryByType'      => $this->buildCategoryByType($hid),
            'subcategoryByParent' => $this->buildSubcategoryByParent($hid),
        ]);
    }

    public function actionView(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $draft = $this->findDraft($id, (int)$household->id);

        return $this->render('view', [
            'draft' => $draft,
            'email' => $draft->importedEmail,
            'categoryOptions' => $this->buildCategoryOptions((int)$household->id),
            'subcategoryMap' => $this->buildSubcategoryMap((int)$household->id),
        ]);
    }

    public function actionConfirm()
    {
        $id = $this->positivePostId('id');

        $household = $this->resolveCurrentHousehold();
        $draft = $this->findDraft($id, (int)$household->id);

        if (!in_array($draft->status, [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE], true)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'This draft is no longer pending.'));
            return $this->redirect(['index']);
        }

        $data = Yii::$app->request->post('ImportedTransactions', []);
        if (!is_array($data)) {
            throw new \yii\web\BadRequestHttpException();
        }
        $service = new EmailImportService();

        if ($service->confirmTransaction($draft, $data, (int)Yii::$app->user->id)) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Movement confirmed.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Could not confirm movement.'));
        }

        return $this->redirect(['index']);
    }

    public function actionAssociate(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $draft = $this->findDraft($id, (int)$household->id);
        if (!in_array($draft->status, [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE], true)
            || $draft->transaction_id !== null) {
            return $this->redirect(['view-email', 'id' => $draft->imported_email_id]);
        }
        $searchModel = new EmailReconciliationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $draft);
        if ($draft->currency !== $household->currency) {
            $dataProvider->query->andWhere('0=1');
        }
        return $this->render('associate', compact('draft', 'searchModel', 'dataProvider'));
    }

    public function actionLink()
    {
        $household = $this->resolveCurrentHousehold();
        $draft = $this->findDraft($this->positivePostId('id'), (int)$household->id);
        $movement = Transactions::findOne([
            'id' => $this->positivePostId('transaction_id'), 'household_id' => $household->id,
        ]);
        if ($movement === null) {
            throw new NotFoundHttpException();
        }
        if ((new EmailImportService())->linkTransaction($draft, $movement, (int)Yii::$app->user->id)) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Email linked. No new movement created.'));
            return $this->redirect(['view-email', 'id' => $draft->imported_email_id, 'ref' => 'index']);
        }
        Yii::$app->session->setFlash('error', Yii::t('app', 'Could not link email. Check amount and status.'));
        return $this->redirect(['associate', 'id' => $draft->id]);
    }

    public function actionUnlink()
    {
        $household = $this->resolveCurrentHousehold();
        $draft = $this->findDraft($this->positivePostId('id'), (int)$household->id);
        $success = (new EmailImportService())->unlinkTransaction($draft, (int)Yii::$app->user->id);
        Yii::$app->session->setFlash($success ? 'success' : 'error', Yii::t('app', $success
            ? 'Email unlinked. Original movement preserved.' : 'Could not unlink email.'));
        return $this->redirect(['view-email', 'id' => $draft->imported_email_id, 'ref' => 'index']);
    }

    private function positivePostId(string $name): int
    {
        $value = Yii::$app->request->post($name);
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($id === false) {
            throw new \yii\web\BadRequestHttpException();
        }
        return (int)$id;
    }

    public function actionReject()
    {
        $id = $this->positivePostId('id');

        $household = $this->resolveCurrentHousehold();
        $draft = $this->findDraft($id, (int)$household->id);

        $service = new EmailImportService();
        $success = $service->rejectTransaction($draft);
        Yii::$app->session->setFlash($success ? 'success' : 'warning', Yii::t('app', $success ? 'Draft rejected.' : 'This draft is no longer pending.'));
        return $this->redirect(['index']);
    }

    public function actionViewEmail(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $hid = (int)$household->id;

        $email = ImportedEmails::find()
            ->household($hid)
            ->andWhere(['id' => $id])
            ->one();

        if (!$email) {
            throw new NotFoundHttpException();
        }

        $ref = Yii::$app->request->get('ref', 'history');

        return $this->render('view-email', ['email' => $email, 'ref' => $ref]);
    }

    public function actionHistory()
    {
        $household = $this->resolveCurrentHousehold();
        $hid = (int)$household->id;

        $emails = ImportedEmails::find()
            ->household($hid)
            ->orderBy(['received_at' => SORT_DESC])
            ->limit(200)
            ->all();

        return $this->render('history', ['emails' => $emails]);
    }

    public function actionDeleteEmail(int $id): \yii\web\Response
    {
        $household = $this->resolveCurrentHousehold();
        $email = ImportedEmails::find()
            ->household((int)$household->id)
            ->andWhere(['id' => $id])
            ->one();

        if (!$email) {
            throw new NotFoundHttpException();
        }

        (new \app\components\MovementPaymentService())->deleteEmailEvidence((int)$household->id, (int)Yii::$app->user->id, $id);
        $email->delete();

        Yii::$app->session->setFlash('success', Yii::t('app', 'Email deleted.'));
        $ref = Yii::$app->request->get('ref', 'history');
        return $this->redirect($ref === 'index' ? ['index'] : ['history']);
    }

    private function findDraft(int $id, int $householdId): ImportedTransactions
    {
        $draft = ImportedTransactions::find()
            ->household($householdId)
            ->andWhere(['id' => $id])
            ->with(['importedEmail'])
            ->one();

        if (!$draft) {
            throw new NotFoundHttpException();
        }
        return $draft;
    }

    private function buildCategoryByType(int $householdId): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'name', 'type'])
            ->where(['household_id' => $householdId, 'parent_id' => null, 'is_active' => 1])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()->all();

        $map = ['income' => [], 'expense' => [], 'both' => []];
        foreach ($rows as $row) {
            $map[$row['type']][] = ['id' => (int)$row['id'], 'name' => $row['name']];
        }
        return $map;
    }

    private function buildSubcategoryByParent(int $householdId): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'parent_id', 'name'])
            ->where(['household_id' => $householdId, 'is_active' => 1])
            ->andWhere(['is not', 'parent_id', null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()->all();

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['parent_id']][] = ['id' => (int)$row['id'], 'name' => $row['name']];
        }
        return $map;
    }
}
