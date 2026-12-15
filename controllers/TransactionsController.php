<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\BudgetCategories;
use app\models\Transactions;
use app\models\search\TransactionsSearch;
use app\models\forms\PaymentStatusForm;
use app\models\forms\TransactionMergeForm;
use app\models\TransactionMerges;
use app\components\MovementPaymentService;
use app\components\TransactionMergeService;
use Yii;
use yii\db\Expression;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\NotFoundHttpException;

class TransactionsController extends BaseController
{
    /** Query parameters that define what the movements list shows. */
    public const LIST_PARAMS = ['TransactionsSearch', 'type', 'year', 'apply_year', 'sort', 'page', 'per-page'];

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'payment' => ['POST'],
                    'grid-save-cell' => ['POST'],
                    'grid-delete-movement' => ['POST'],
                    'grid-toggle-visibility' => ['POST'],
                    'merge' => ['GET'],
                    'merge-preview' => ['POST'],
                    'merge-commit' => ['POST'],
                    'merge-undo' => ['POST'],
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

    public function actionIndex(?string $type = null)
    {
        $household = $this->resolveCurrentHousehold();
        $searchModel = new TransactionsSearch();
        $params = Yii::$app->request->queryParams;
        $selectedYear = (int)Yii::$app->request->get('year', 0);

        if ($type !== null && in_array($type, array_keys(Transactions::getTypeOptions()), true)) {
            $params['TransactionsSearch']['type'] = $type;
        }

        if ($selectedYear >= 1900 && $selectedYear <= 2100 && Yii::$app->request->get('apply_year') !== null) {
            $params['TransactionsSearch'] = $params['TransactionsSearch'] ?? [];
            $params['TransactionsSearch']['date_from'] = sprintf('%04d-01-01', $selectedYear);
            $params['TransactionsSearch']['date_to'] = sprintf('%04d-12-31', $selectedYear);
        }

        $dataProvider = $searchModel->search($params, (int)$household->id);
        $dataProvider->pagination->pageSize = 20;
        $yearOptions = $this->buildYearOptions((int)$household->id);
        if ($selectedYear === 0) {
            $selectedYear = $this->detectYearFromDateRange((string)$searchModel->date_from, (string)$searchModel->date_to) ?? 0;
        }

        $householdMemberCount = (int)\app\models\Users::find()
            ->where(['household_id' => (int)$household->id])
            ->count();

        return $this->render('index', [
            'household'            => $household,
            'searchModel'          => $searchModel,
            'dataProvider'         => $dataProvider,
            'categoryByType'       => $this->buildCategoryByType((int)$household->id),
            'subcategoryByParent'  => $this->buildSubcategoryByParent((int)$household->id),
            'yearOptions'          => $yearOptions,
            'selectedYear'         => $selectedYear,
            'householdMemberCount' => $householdMemberCount,
        ]);
    }

    public function actionGrid()
    {
        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;
        $year = $this->normalizeYear((int)Yii::$app->request->get('year', (int)date('Y')));
        $type = (string)Yii::$app->request->get('type', Transactions::TYPE_EXPENSE);
        $showAll = (string)Yii::$app->request->get('show_all', '0') === '1';
        if (!in_array($type, [Transactions::TYPE_INCOME, Transactions::TYPE_EXPENSE], true)) {
            $type = Transactions::TYPE_EXPENSE;
        }

        $macroOptions = $this->buildCategoryOptions($householdId, $type);
        $macroCategoryId = (int)Yii::$app->request->get('macro_category_id', 0);
        if ($macroCategoryId <= 0 || !isset($macroOptions[$macroCategoryId])) {
            $macroCategoryId = !empty($macroOptions) ? (int)array_key_first($macroOptions) : 0;
        }

        $subcategories = [];
        $totalSubcategoriesCount = 0;
        $visibleSubcategoriesCount = 0;
        if ($macroCategoryId > 0) {
            $baseQuery = BudgetCategories::find()
                ->where([
                    'household_id' => $householdId,
                    'parent_id' => $macroCategoryId,
                    'is_active' => 1,
                ])
                ->andWhere(['type' => [BudgetCategories::TYPE_BOTH, $type]]);

            $totalSubcategoriesCount = (int)(clone $baseQuery)->count();
            $visibleSubcategoriesCount = (int)(clone $baseQuery)->andWhere(['grid_visible' => 1])->count();

            $query = BudgetCategories::find()
                ->select(['id', 'name', 'grid_visible'])
                ->where([
                    'household_id' => $householdId,
                    'parent_id' => $macroCategoryId,
                    'is_active' => 1,
                ])
                ->andWhere(['type' => [BudgetCategories::TYPE_BOTH, $type]])
                ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);

            if (!$showAll) {
                $query->andWhere(['grid_visible' => 1]);
            }

            $subcategories = $query->asArray()->all();
        }

        $monthLabels = $this->buildMonthLabels();
        $matrix = [];
        $countMatrix = [];
        $rowTotals = [];
        $columnTotals = array_fill(1, 12, 0.0);
        $columnCounts = array_fill(1, 12, 0);
        $subcategoriesData = [];
        $subcategoriesIds = [];

        foreach ($subcategories as $subcategory) {
            $subId = (int)$subcategory['id'];
            $subcategoriesData[$subId] = [
                'name' => (string)$subcategory['name'],
                'grid_visible' => (int)($subcategory['grid_visible'] ?? 1),
            ];
            $subcategoriesIds[] = $subId;
            $rowTotals[$subId] = 0.0;

            for ($month = 1; $month <= 12; $month++) {
                $matrix[$subId][$month] = 0.0;
                $countMatrix[$subId][$month] = 0;
            }
        }

        if (!empty($subcategoriesIds) && $macroCategoryId > 0) {
            $rows = Transactions::find()
                ->select([
                    'subcategory_id',
                    'month_no' => new Expression('MONTH(transaction_date)'),
                    'total_amount' => new Expression('SUM(amount)'),
                    'entries_count' => new Expression('COUNT(*)'),
                ])
                ->where([
                    'household_id' => $householdId,
                    'type' => $type,
                    'category_id' => $macroCategoryId,
                ])
                ->andWhere(['subcategory_id' => $subcategoriesIds])
                ->andWhere(new Expression('YEAR(transaction_date) = :year', [':year' => $year]))
                ->groupBy(['subcategory_id', new Expression('MONTH(transaction_date)')])
                ->asArray()
                ->all();

            foreach ($rows as $row) {
                $subId = (int)($row['subcategory_id'] ?? 0);
                $month = (int)($row['month_no'] ?? 0);
                if ($subId <= 0 || $month < 1 || $month > 12) {
                    continue;
                }

                $amount = round((float)$row['total_amount'], 2);
                $entriesCount = (int)($row['entries_count'] ?? 0);
                $matrix[$subId][$month] = $amount;
                $countMatrix[$subId][$month] = $entriesCount;
                $rowTotals[$subId] += $amount;
                $columnTotals[$month] += $amount;
                $columnCounts[$month] += $entriesCount;
            }
        }

        $gridTotal = array_sum($columnTotals);

        return $this->render('grid', [
            'household' => $household,
            'year' => $year,
            'type' => $type,
            'typeOptions' => Transactions::getTypeOptions(),
            'macroCategoryId' => $macroCategoryId,
            'macroOptions' => $macroOptions,
            'showAll' => $showAll,
            'totalSubcategoriesCount' => $totalSubcategoriesCount,
            'visibleSubcategoriesCount' => $visibleSubcategoriesCount,
            'monthLabels' => $monthLabels,
            'subcategoriesData' => $subcategoriesData,
            'matrix' => $matrix,
            'countMatrix' => $countMatrix,
            'rowTotals' => $rowTotals,
            'columnTotals' => $columnTotals,
            'columnCounts' => $columnCounts,
            'gridTotal' => $gridTotal,
            'yearOptions' => $this->buildYearOptions($householdId),
            'cellDataUrl' => Url::to(['grid-cell-data']),
            'saveCellUrl' => Url::to(['grid-save-cell']),
            'deleteMovementUrl' => Url::to(['grid-delete-movement']),
            'editMovementUrl' => Url::to(['update']),
            'toggleVisibilityUrl' => Url::to(['grid-toggle-visibility']),
        ]);
    }

    public function actionGridCellData(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;

        $subcategoryId = (int)Yii::$app->request->get('subcategory_id', 0);
        $month = $this->normalizeMonth((int)Yii::$app->request->get('month', 0));
        $year = $this->normalizeYear((int)Yii::$app->request->get('year', (int)date('Y')));
        $type = (string)Yii::$app->request->get('type', Transactions::TYPE_EXPENSE);

        if ($subcategoryId <= 0 || $month === null || !in_array($type, [Transactions::TYPE_INCOME, Transactions::TYPE_EXPENSE], true)) {
            return ['ok' => false, 'message' => Yii::t('app', 'Invalid cell selection.')];
        }

        $subcategory = BudgetCategories::findOne([
            'id' => $subcategoryId,
            'household_id' => $householdId,
        ]);
        if ($subcategory === null || $subcategory->parent_id === null) {
            return ['ok' => false, 'message' => Yii::t('app', 'Subcategory not found.')];
        }

        $movements = Transactions::find()
            ->with('activeMerge')
            ->where([
                'household_id' => $householdId,
                'type' => $type,
                'subcategory_id' => $subcategoryId,
            ])
            ->andWhere(new Expression('YEAR(transaction_date) = :year', [':year' => $year]))
            ->andWhere(new Expression('MONTH(transaction_date) = :month', [':month' => $month]))
            ->orderBy(['transaction_date' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $items = [];
        $total = 0.0;
        foreach ($movements as $movement) {
            $amount = round((float)$movement->amount, 2);
            $items[] = [
                'id' => (int)$movement->id,
                'date' => (string)$movement->transaction_date,
                'amount' => $amount,
                'description' => (string)$movement->description,
                'has_merge' => $movement->activeMerge !== null,
            ];
            $total += $amount;
        }

        return [
            'ok' => true,
            'subcategory' => [
                'id' => (int)$subcategory->id,
                'name' => (string)$subcategory->name,
                'category_id' => (int)$subcategory->parent_id,
            ],
            'total' => round($total, 2),
            'count' => count($items),
            'items' => $items,
        ];
    }

    public function actionGridSaveCell(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;

        $type = (string)Yii::$app->request->post('type', Transactions::TYPE_EXPENSE);
        $categoryId = (int)Yii::$app->request->post('category_id', 0);
        $subcategoryId = (int)Yii::$app->request->post('subcategory_id', 0);
        $year = $this->normalizeYear((int)Yii::$app->request->post('year', (int)date('Y')));
        $month = $this->normalizeMonth((int)Yii::$app->request->post('month', 0));
        $amount = $this->normalizeDecimal(Yii::$app->request->post('amount', null));
        $description = trim((string)Yii::$app->request->post('description', ''));
        $notes = trim((string)Yii::$app->request->post('notes', ''));
        $transactionDate = trim((string)Yii::$app->request->post('transaction_date', ''));

        if (!in_array($type, [Transactions::TYPE_INCOME, Transactions::TYPE_EXPENSE], true)) {
            return ['ok' => false, 'message' => Yii::t('app', 'Invalid type.')];
        }
        if ($categoryId <= 0 || $subcategoryId <= 0 || $month === null) {
            return ['ok' => false, 'message' => Yii::t('app', 'Missing category, subcategory or month.')];
        }
        if ($amount === null || $amount <= 0) {
            return ['ok' => false, 'message' => Yii::t('app', 'Amount must be greater than zero.')];
        }

        $category = BudgetCategories::findOne([
            'id' => $categoryId,
            'household_id' => $householdId,
            'parent_id' => null,
        ]);
        if ($category === null) {
            return ['ok' => false, 'message' => Yii::t('app', 'Macro area not found.')];
        }

        $subcategory = BudgetCategories::findOne([
            'id' => $subcategoryId,
            'household_id' => $householdId,
            'parent_id' => $categoryId,
        ]);
        if ($subcategory === null) {
            return ['ok' => false, 'message' => Yii::t('app', 'Subcategory not found for selected macro area.')];
        }

        if (!in_array((string)$category->type, [BudgetCategories::TYPE_BOTH, $type], true)) {
            return ['ok' => false, 'message' => Yii::t('app', 'Selected macro area is not compatible with movement type.')];
        }

        $date = $this->normalizeDateForGrid($transactionDate, $year, $month);

        $model = new Transactions();
        $model->household_id = $householdId;
        $model->type = $type;
        $model->transaction_date = $date;
        $model->amount = $amount;
        $model->category_id = $categoryId;
        $model->subcategory_id = $subcategoryId;
        $model->description = $description;
        $model->notes = $notes !== '' ? $notes : null;
        $model->source = Transactions::SOURCE_MANUAL;
        $model->created_by = Yii::$app->user->id !== null ? (int)Yii::$app->user->id : null;

        if (!$model->save()) {
            return [
                'ok' => false,
                'message' => Yii::t('app', 'Unable to save movement.'),
                'errors' => $model->getFirstErrors(),
            ];
        }

        return [
            'ok' => true,
            'message' => Yii::t('app', 'Movement saved.'),
            'id' => (int)$model->id,
        ];
    }

    public function actionGridDeleteMovement(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;
        $movementId = (int)Yii::$app->request->post('id', 0);

        if ($movementId <= 0) {
            return ['ok' => false, 'message' => Yii::t('app', 'Invalid movement id.')];
        }

        $model = Transactions::findOne([
            'id' => $movementId,
            'household_id' => $householdId,
        ]);
        if ($model === null) {
            return ['ok' => false, 'message' => Yii::t('app', 'Movement not found.')];
        }

        if (!$model->delete()) {
            return ['ok' => false, 'message' => Yii::t('app', 'Unable to delete movement.')];
        }

        return ['ok' => true, 'message' => Yii::t('app', 'Movement deleted.')];
    }

    public function actionGridToggleVisibility()
    {
        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;

        $subcategoryId = (int)Yii::$app->request->post('subcategory_id', 0);
        $gridVisible = (int)Yii::$app->request->post('grid_visible', 1);
        $year = $this->normalizeYear((int)Yii::$app->request->post('year', (int)date('Y')));
        $type = (string)Yii::$app->request->post('type', Transactions::TYPE_EXPENSE);
        $macroCategoryId = (int)Yii::$app->request->post('macro_category_id', 0);
        $showAll = (string)Yii::$app->request->post('show_all', '0') === '1' ? 1 : 0;

        if ($subcategoryId > 0) {
            $subcategory = BudgetCategories::findOne([
                'id' => $subcategoryId,
                'household_id' => $householdId,
            ]);
            if ($subcategory !== null && $subcategory->parent_id !== null) {
                $subcategory->grid_visible = $gridVisible === 1 ? 1 : 0;
                $subcategory->save(false);
                Yii::$app->session->setFlash('success', Yii::t('app', 'Grid visibility updated.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Subcategory not found.'));
            }
        }

        return $this->redirect([
            'grid',
            'year' => $year,
            'type' => $type,
            'macro_category_id' => $macroCategoryId,
            'show_all' => $showAll,
        ]);
    }

    public function actionCreate(?string $type = null)
    {
        $household = $this->resolveCurrentHousehold();
        $model = new Transactions();
        $model->household_id = (int)$household->id;
        $model->transaction_date = date('Y-m-d');
        $model->type = in_array((string)$type, array_keys(Transactions::getTypeOptions()), true)
            ? (string)$type
            : Transactions::TYPE_EXPENSE;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->household_id = (int)$household->id;
            $model->created_by = (int)(Yii::$app->user->id ?? 0);
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Movement saved.'));
                return $this->redirect(['index', 'type' => $model->type]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'household' => $household,
            'categoryOptions' => $this->buildCategoryOptions((int)$household->id, (string)$model->type),
            'subcategoryMap' => $this->buildSubcategoryMap((int)$household->id, (string)$model->type),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        $returnRoute = $this->gridReturnRoute((int)$household->id);
        if ($model->isMergeLocked()) return $this->redirect(['merge', 'id' => $model->id]);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->household_id = (int)$household->id;
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Movement updated.'));
                return $this->redirect($returnRoute ?? ['index', 'type' => $model->type]);
            }
        }

        return $this->render('update', [
            'returnRoute' => $returnRoute,
            'model' => $model,
            'household' => $household,
            'categoryOptions' => $this->buildCategoryOptions((int)$household->id, (string)$model->type),
            'subcategoryMap' => $this->buildSubcategoryMap((int)$household->id, (string)$model->type),
        ]);
    }

    /** Only accept a fixed local route with validated grid filters, never a client-supplied URL. */
    private function gridReturnRoute(int $householdId): ?array
    {
        $request = Yii::$app->request;
        if ($request->get('return_to') === null) return null;
        $year = $request->get('grid_year');
        $type = $request->get('grid_type');
        $category = $request->get('grid_category_id');
        $showAll = $request->get('grid_show_all');
        if ($request->get('return_to') !== 'grid'
            || !is_scalar($year) || !preg_match('/^(?:(?:19|20)\d{2}|2100)$/D', (string)$year)
            || !in_array($type, [Transactions::TYPE_INCOME, Transactions::TYPE_EXPENSE], true)
            || !is_scalar($category) || !ctype_digit((string)$category) || (int)$category <= 0
            || !in_array($showAll, ['0', '1'], true)
            || !isset($this->buildCategoryOptions($householdId, $type)[(int)$category])) {
            throw new \yii\web\BadRequestHttpException(Yii::t('app', 'Invalid grid filters.'));
        }
        return ['grid', 'year' => (int)$year, 'type' => $type,
            'macro_category_id' => (int)$category, 'show_all' => (int)$showAll];
    }

    public function actionDelete(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        $type = $model->type;
        if (!$model->delete()) throw new \yii\web\ConflictHttpException(Yii::t('app', 'Undo the merge before changing this movement.'));
        Yii::$app->session->setFlash('success', Yii::t('app', 'Movement deleted.'));

        return $this->redirect(['index', 'type' => $type]);
    }

    public function actionPayment()
    {
        $household = $this->resolveCurrentHousehold();
        $form = new PaymentStatusForm();
        if (!$form->load($this->request->post())) {
            throw new \yii\web\BadRequestHttpException(Yii::t('app', 'Invalid payment status.'));
        }
        (new MovementPaymentService())->change((int)$household->id, (int)Yii::$app->user->id, $form);
        Yii::$app->session->setFlash('success', Yii::t('app', 'Payment status updated.'));

        // Back to the same list: only its own filters, on a fixed local route.
        return $this->redirect(['index'] + array_intersect_key($this->request->queryParams, array_flip(self::LIST_PARAMS)));
    }

    private function findModel(int $id, int $householdId): Transactions
    {
        $model = Transactions::find()->withMerged()->where(['id' => $id, 'household_id' => $householdId])->one();
        if ($model === null) throw new NotFoundHttpException();
        return $model;
    }

    public function actionMerge(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        if ($model->merged_into_id !== null) return $this->redirect(['merge', 'id' => $model->merged_into_id]);
        $merge = TransactionMerges::findOne(['household_id' => $household->id, 'primary_transaction_id' => $id, 'undone_at' => null]);
        $searchModel = new \app\models\search\EmailReconciliationSearch();
        $dataProvider = null;
        if ($merge === null) {
            $draft = new \app\models\ImportedTransactions([
                'household_id' => $household->id, 'transaction_type' => $model->type,
                'transaction_date' => $model->transaction_date, 'amount' => $model->amount,
            ]);
            $dataProvider = $searchModel->search($this->request->queryParams, $draft);
            $dataProvider->query->andWhere(['<>', 'id', $id])->andWhere(['not in', 'id', TransactionMerges::find()
                ->select('primary_transaction_id')->where(['household_id' => $household->id, 'undone_at' => null])]);
        }
        $selectedIds = $this->request->get('selected_ids', []);
        if (is_string($selectedIds) && strlen($selectedIds) <= 256) {
            try {
                $selectedIds = \yii\helpers\Json::decode($selectedIds);
            } catch (\yii\base\InvalidArgumentException $exception) {
                $selectedIds = [];
            }
        }
        $selectedIds = is_array($selectedIds) ? array_slice($selectedIds, 0, 20) : [];
        $selectedIds = array_map('intval', array_filter($selectedIds, static fn($value) => is_scalar($value) && preg_match('/\A[1-9][0-9]{0,9}\z/D', (string)$value)));
        return $this->render('merge', compact('household', 'model', 'merge', 'searchModel', 'dataProvider', 'selectedIds'));
    }

    public function actionMergePreview(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $data = $this->request->post('TransactionMergeForm', []);
        if (is_array($data) && (!array_key_exists('duplicate_ids', $data) || $data['duplicate_ids'] === [])) {
            $this->findModel($id, (int)$household->id);
            return $this->redirect(['merge', 'id' => $id]);
        }
        return $this->renderMergePreview($household, $this->mergeForm($id));
    }

    public function actionMergeCommit(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $form = $this->mergeForm($id);
        try {
            (new TransactionMergeService())->merge((int)$household->id, (int)Yii::$app->user->id, $form);
        } catch (\yii\web\ConflictHttpException $exception) {
            return $this->renderMergePreview($household, $form, $exception);
        }
        Yii::$app->session->setFlash('success', Yii::t('app', 'Duplicates merged.'));
        return $this->redirect(['merge', 'id' => $id]);
    }

    public function actionMergeUndo(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        try {
            (new TransactionMergeService())->undo((int)$household->id, (int)Yii::$app->user->id, $id);
        } catch (\yii\web\ConflictHttpException $exception) {
            $merge = TransactionMerges::findOne(['id' => $id, 'household_id' => $household->id]);
            if ($merge === null) throw new NotFoundHttpException();
            Yii::$app->session->setFlash('warning', $exception->getMessage());
            return $this->redirect(['merge', 'id' => $merge->primary_transaction_id]);
        }
        Yii::$app->session->setFlash('success', Yii::t('app', 'Merge undone.'));
        return $this->redirect(['index']);
    }

    private function renderMergePreview($household, TransactionMergeForm $form, ?\yii\web\ConflictHttpException $conflict = null)
    {
        $service = new TransactionMergeService();
        $canMerge = true;
        try {
            $selection = $service->preview((int)$household->id, (int)Yii::$app->user->id, $form);
        } catch (\yii\web\ConflictHttpException $exception) {
            $conflict = $exception;
            $canMerge = false;
            $selection = $service->reviewSelection((int)$household->id, (int)Yii::$app->user->id, $form);
        }
        $mergeWarning = $conflict === null ? null : $conflict->getMessage();
        if ($mergeWarning !== null) Yii::$app->session->setFlash('warning', $mergeWarning);
        $form->fingerprint = $selection['fingerprint'];
        $form->request_token = bin2hex(random_bytes(32));
        $form->confirmed = '0';
        return $this->render('merge-preview', compact('household', 'form', 'selection', 'canMerge', 'mergeWarning'));
    }

    private function mergeForm(int $id): TransactionMergeForm
    {
        $data = $this->request->post('TransactionMergeForm');
        if (!is_array($data)) throw new \yii\web\BadRequestHttpException();
        $form = new TransactionMergeForm();
        $form->setAttributes($data);
        $form->primary_id = $id;
        return $form;
    }

    private function buildCategoryOptions(int $householdId, string $type): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'name'])
            ->where([
                'household_id' => $householdId,
                'parent_id' => null,
                'is_active' => 1,
            ])
            ->andWhere(['type' => [BudgetCategories::TYPE_BOTH, $type]])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()
            ->all();

        return ArrayHelper::map($rows, 'id', 'name');
    }

    private function buildSubcategoryMap(int $householdId, string $type): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'parent_id', 'name'])
            ->where([
                'household_id' => $householdId,
                'is_active' => 1,
            ])
            ->andWhere(['is not', 'parent_id', null])
            ->andWhere(['type' => [BudgetCategories::TYPE_BOTH, $type]])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()
            ->all();

        $grouped = [];
        foreach ($rows as $row) {
            $parentId = (int)($row['parent_id'] ?? 0);
            $grouped[$parentId][] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
            ];
        }

        return $grouped;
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

    /**
     * @return int[]
     */
    private function buildYearOptions(int $householdId): array
    {
        $years = Transactions::find()
            ->where(['household_id' => $householdId])
            ->select(['year_value' => new Expression('YEAR(transaction_date)')])
            ->groupBy(new Expression('YEAR(transaction_date)'))
            ->orderBy(['year_value' => SORT_DESC])
            ->column();

        $normalized = array_values(array_unique(array_map(static fn($year): int => (int)$year, $years)));
        $normalized = array_values(array_filter($normalized, static fn(int $year): bool => $year >= 1900 && $year <= 2100));

        if (empty($normalized)) {
            $normalized[] = (int)date('Y');
        } elseif (!in_array((int)date('Y'), $normalized, true)) {
            $normalized[] = (int)date('Y');
            rsort($normalized, SORT_NUMERIC);
        }

        return $normalized;
    }

    private function detectYearFromDateRange(string $dateFrom, string $dateTo): ?int
    {
        if ($dateFrom === '' || $dateTo === '') {
            return null;
        }

        if (!preg_match('/^(\d{4})-01-01$/', $dateFrom, $fromMatches)) {
            return null;
        }

        if (!preg_match('/^(\d{4})-12-31$/', $dateTo, $toMatches)) {
            return null;
        }

        $fromYear = (int)$fromMatches[1];
        $toYear = (int)$toMatches[1];
        if ($fromYear !== $toYear) {
            return null;
        }

        return $fromYear;
    }

    /**
     * @return array<int,string>
     */
    private function buildMonthLabels(): array
    {
        $labels = [];
        for ($month = 1; $month <= 12; $month++) {
            $labels[$month] = Yii::$app->formatter->asDate(sprintf('2000-%02d-01', $month), 'MMM');
        }

        return $labels;
    }

    private function normalizeYear(int $year): int
    {
        return ($year >= 1900 && $year <= 2100) ? $year : (int)date('Y');
    }

    private function normalizeMonth(int $month): ?int
    {
        return ($month >= 1 && $month <= 12) ? $month : null;
    }

    private function normalizeDecimal($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        if (!is_string($value)) {
            return null;
        }

        $clean = trim($value);
        if ($clean === '') {
            return null;
        }

        $clean = str_replace(["\xc2\xa0", ' '], '', $clean);
        if (!preg_match('/^-?[0-9.,]+$/', $clean)) {
            return null;
        }

        $commaPos = strrpos($clean, ',');
        $dotPos = strrpos($clean, '.');

        if ($commaPos !== false && $dotPos !== false) {
            if ($commaPos > $dotPos) {
                // es: 1.234,56
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // es: 1,234.56
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($commaPos !== false) {
            // es: 1234,56
            $clean = str_replace(',', '.', $clean);
        } else {
            // only dot or integer (es: 1.2 / 1234)
            // keep as is to avoid 1.2 -> 12 regression
        }

        if (!preg_match('/^-?\d+(\.\d+)?$/', $clean)) {
            return null;
        }

        return (float)$clean;
    }

    private function normalizeDateForGrid(string $date, int $year, int $month): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches) === 1) {
            $inputYear = (int)$matches[1];
            $inputMonth = (int)$matches[2];
            $inputDay = (int)$matches[3];
            if ($inputYear === $year && $inputMonth === $month && $inputDay >= 1 && $inputDay <= 31) {
                return $date;
            }
        }

        return sprintf('%04d-%02d-01', $year, $month);
    }
}
