<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\BudgetCategories;
use app\models\InstallmentPlans;
use app\models\Transactions;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Inflector;

class CategoriesController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete'        => ['POST'],
                    'toggle'        => ['POST'],
                    'toggle-ajax'   => ['POST'],
                    'create-ajax'   => ['POST'],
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
        $macros = BudgetCategories::find()
            ->household((int)$household->id)
            ->andWhere(['parent_id' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->all();

        return $this->render('index', [
            'household' => $household,
            'macros' => $macros,
        ]);
    }

    public function actionCreate(?int $parentId = null)
    {
        $household = $this->resolveCurrentHousehold();
        $model = new BudgetCategories();
        $model->household_id = (int)$household->id;
        $model->sort_order = 0;
        $model->is_active = 1;

        if ($parentId !== null && $parentId > 0) {
            $parent = $this->findModel($parentId, (int)$household->id);
            $model->parent_id = (int)$parent->id;
            $model->type = (string)$parent->type;
        } else {
            $model->type = BudgetCategories::TYPE_EXPENSE;
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->normalizeCategoryBeforeSave($model, (int)$household->id);
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Category saved.'));
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'parentOptions' => $this->buildParentOptions((int)$household->id),
            'typeOptions' => BudgetCategories::getTypeOptions(),
            'parentTypeMap' => $this->buildParentTypeMap((int)$household->id),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        $oldParentId = $model->parent_id !== null ? (int)$model->parent_id : null;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->normalizeCategoryBeforeSave($model, (int)$household->id);
            if (!$model->hasErrors() && $model->save()) {
                $newParentId = $model->parent_id !== null ? (int)$model->parent_id : null;
                if ($oldParentId !== null && $newParentId !== null && $oldParentId !== $newParentId) {
                    $this->realignAfterParentChange((int)$model->id, $newParentId, (int)$household->id);
                }
                Yii::$app->session->setFlash('success', Yii::t('app', 'Category updated.'));
                return $this->redirect(['index']);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'parentOptions' => $this->buildParentOptions((int)$household->id),
            'typeOptions' => BudgetCategories::getTypeOptions(),
            'parentTypeMap' => $this->buildParentTypeMap((int)$household->id),
        ]);
    }

    public function actionToggle(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        $model->is_active = $model->is_active ? 0 : 1;
        $model->save(false);

        Yii::$app->session->setFlash('success', Yii::t('app', 'Category status updated.'));
        return $this->redirect(['index']);
    }

    public function actionToggleAjax(): \yii\web\Response
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $household = $this->resolveCurrentHousehold();
        $id = (int)Yii::$app->request->post('id', 0);
        $model = $this->findModel($id, (int)$household->id);
        $model->is_active = $model->is_active ? 0 : 1;
        $model->save(false);
        return $this->asJson(['success' => true, 'is_active' => (int)$model->is_active]);
    }

    public function actionDelete(int $id)
    {
        $household = $this->resolveCurrentHousehold();
        $model = $this->findModel($id, (int)$household->id);
        $hasChildren = BudgetCategories::find()->where(['parent_id' => $model->id])->exists();
        $isUsed = $this->isCategoryUsed((int)$model->id);

        if ($hasChildren || $isUsed) {
            $model->is_active = 0;
            $model->save(false);
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Category in use: switched to inactive.'));
            return $this->redirect(['index']);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Category deleted.'));
        return $this->redirect(['index']);
    }

    public function actionCreateAjax(): \yii\web\Response
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;

        $name     = trim((string)Yii::$app->request->post('name', ''));
        $type     = (string)Yii::$app->request->post('type', '');
        $parentId = Yii::$app->request->post('parent_id');
        $parentId = $parentId !== null && $parentId !== '' ? (int)$parentId : null;

        if ($name === '') {
            return $this->asJson(['success' => false, 'errors' => ['name' => [Yii::t('app', 'Name cannot be empty.')]]]);
        }

        // Validate parent belongs to household
        if ($parentId !== null) {
            $parent = BudgetCategories::findOne(['id' => $parentId, 'household_id' => $householdId]);
            if ($parent === null) {
                return $this->asJson(['success' => false, 'errors' => ['parent_id' => [Yii::t('app', 'Invalid parent category.')]]]);
            }
            $type = (string)$parent->type;
        }

        if (!in_array($type, ['income', 'expense', 'both'], true)) {
            return $this->asJson(['success' => false, 'errors' => ['type' => [Yii::t('app', 'Invalid type.')]]]);
        }

        // Dedup check (case-insensitive)
        $exists = BudgetCategories::find()
            ->where(['household_id' => $householdId, 'parent_id' => $parentId])
            ->andWhere(['LOWER(TRIM(name))' => mb_strtolower(trim($name))])
            ->exists();

        if ($exists) {
            return $this->asJson(['success' => false, 'errors' => ['name' => [Yii::t('app', 'Category already exists.')]]]);
        }

        $model = new BudgetCategories();
        $model->household_id = $householdId;
        $model->name = $name;
        $model->type = $type;
        $model->parent_id = $parentId;
        $model->slug = Inflector::slug($name);
        $model->is_active = 1;

        if (!$model->save()) {
            return $this->asJson(['success' => false, 'errors' => $model->errors]);
        }

        return $this->asJson([
            'success'   => true,
            'id'        => $model->id,
            'name'      => $model->name,
            'type'      => $model->type,
            'parent_id' => $model->parent_id,
        ]);
    }

    private function findModel(int $id, int $householdId): BudgetCategories
    {
        return $this->findHouseholdModel(BudgetCategories::class, $id, $householdId);
    }

    /**
     * When a subcategory is moved under a different macro area, keep referencing
     * records consistent: category_id must point to the new parent and, when the
     * new macro area has a definite type (income/expense), the movement type
     * must follow it — otherwise the movements disappear from the filtered lists.
     */
    private function realignAfterParentChange(int $subcategoryId, int $newParentId, int $householdId): void
    {
        $condition = ['subcategory_id' => $subcategoryId, 'household_id' => $householdId];

        $txAttributes = ['category_id' => $newParentId];
        $draftAttributes = ['category_id' => $newParentId];

        $parent = BudgetCategories::findOne(['id' => $newParentId, 'household_id' => $householdId]);
        if ($parent !== null && in_array((string)$parent->type, [Transactions::TYPE_INCOME, Transactions::TYPE_EXPENSE], true)) {
            $txAttributes['type'] = (string)$parent->type;
            $draftAttributes['transaction_type'] = (string)$parent->type;
        }

        Transactions::updateAll($txAttributes, $condition);
        InstallmentPlans::updateAll(['category_id' => $newParentId], $condition);
        \app\models\ImportedTransactions::updateAll($draftAttributes, $condition);
    }

    private function normalizeCategoryBeforeSave(BudgetCategories $model, int $householdId): void
    {
        $model->household_id = $householdId;
        $model->name = trim((string)$model->name);
        $model->slug = trim((string)$model->slug);
        if ($model->slug === '') {
            $model->slug = Inflector::slug($model->name);
        } else {
            $model->slug = Inflector::slug($model->slug);
        }

        if ($model->parent_id) {
            if (!$model->isNewRecord && (int)$model->parent_id === (int)$model->id) {
                $model->addError('parent_id', Yii::t('app', 'A category cannot be its own parent.'));
                return;
            }
            if (!$model->isNewRecord
                && BudgetCategories::find()->where(['parent_id' => $model->id])->exists()
            ) {
                $model->addError('parent_id', Yii::t('app', 'A macro area with subcategories cannot become a subcategory.'));
                return;
            }
            $parent = BudgetCategories::findOne([
                'id' => $model->parent_id,
                'household_id' => $householdId,
            ]);
            if ($parent !== null) {
                $model->type = (string)$parent->type;
            }
        }
    }

    private function buildParentOptions(int $householdId): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'name'])
            ->household($householdId)
            ->andWhere(['parent_id' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()
            ->all();

        return ArrayHelper::map($rows, 'id', 'name');
    }

    private function buildParentTypeMap(int $householdId): array
    {
        $rows = BudgetCategories::find()
            ->select(['id', 'type'])
            ->household($householdId)
            ->andWhere(['parent_id' => null])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[(string)$row['id']] = (string)$row['type'];
        }

        return $map;
    }

    private function isCategoryUsed(int $categoryId): bool
    {
        $usedInTransactions = Transactions::find()->withMerged()
            ->where([
                'or',
                ['category_id' => $categoryId],
                ['subcategory_id' => $categoryId],
            ])
            ->exists();

        if ($usedInTransactions) {
            return true;
        }

        return InstallmentPlans::find()
            ->where([
                'or',
                ['category_id' => $categoryId],
                ['subcategory_id' => $categoryId],
            ])
            ->exists();
    }
}
