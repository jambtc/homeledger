<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\BudgetTemplateImportService;
use app\models\BudgetCategories;
use app\models\Households;
use app\models\ImportRuns;
use app\models\forms\ImportUploadForm;
use Yii;
use yii\data\Pagination;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Json;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class ImportsController extends BaseController
{
    private const PREVIEW_PAGE_SIZE_DEFAULT = 50;
    private const PREVIEW_PAGE_SIZE_MAX = 200;

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'upload' => ['POST'],
                    'import' => ['POST'],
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
        $uploadModel = new ImportUploadForm();
        [$categoryOptions, $subcategoryMap, $defaultCategoryId] = $this->buildCategorySelectors((int)$household->id);
        if ($defaultCategoryId !== null) {
            $uploadModel->category_id = $defaultCategoryId;
        }
        $runs = ImportRuns::find()
            ->with(['category', 'subcategory'])
            ->where(['household_id' => (int)$household->id])
            ->orderBy(['id' => SORT_DESC])
            ->limit(20)
            ->all();

        return $this->render('index', [
            'household' => $household,
            'uploadModel' => $uploadModel,
            'runs' => $runs,
            'categoryOptions' => $categoryOptions,
            'subcategoryMap' => $subcategoryMap,
            'canManageImports' => $this->canManageImports(),
        ]);
    }

    public function actionUpload()
    {
        $this->prepareLongRunningAction();
        $this->ensureImportPrivilege();

        $household = $this->resolveCurrentHousehold();
        $uploadModel = new ImportUploadForm();
        if (!$uploadModel->load(Yii::$app->request->post())) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Invalid upload payload.'));
            return $this->redirect(['index']);
        }
        $uploadModel->file = UploadedFile::getInstance($uploadModel, 'file');

        if (!$uploadModel->validate()) {
            Yii::$app->session->setFlash('error', implode(' ', $uploadModel->getFirstErrors()));
            return $this->redirect(['index']);
        }

        $stagingDir = Yii::getAlias('@runtime/imports/' . (int)$household->id);
        FileHelper::createDirectory($stagingDir, 0775, true);

        $extension = strtolower((string)($uploadModel->file->extension ?? 'xlsx'));
        $storedFilename = date('YmdHis') . '-' . Yii::$app->security->generateRandomString(12) . '.' . $extension;
        $storagePath = $stagingDir . DIRECTORY_SEPARATOR . $storedFilename;
        if (!$uploadModel->file->saveAs($storagePath, false)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Upload failed: unable to save file.'));
            return $this->redirect(['index']);
        }

        $sourceHash = hash_file('sha256', $storagePath) ?: null;
        if ($sourceHash !== null) {
            $existingRun = ImportRuns::find()
                ->where([
                    'household_id' => (int)$household->id,
                    'source_hash' => $sourceHash,
                    'category_id' => (int)$uploadModel->category_id,
                    'import_format' => ImportRuns::FORMAT_ROW_TEMPLATE,
                ])
                ->andWhere((int)$uploadModel->subcategory_id > 0 ? ['subcategory_id' => (int)$uploadModel->subcategory_id] : ['subcategory_id' => null])
                ->andWhere(['in', 'status', [ImportRuns::STATUS_PREVIEW, ImportRuns::STATUS_IMPORTED]])
                ->orderBy(['id' => SORT_DESC])
                ->one();

            if ($existingRun !== null) {
                @unlink($storagePath);
                Yii::$app->session->setFlash('info', Yii::t('app', 'File already uploaded. Reusing previous preview.'));
                return $this->redirect(['preview', 'id' => $existingRun->id]);
            }
        }

        $service = new BudgetTemplateImportService();
        $destination = $this->buildDestinationContext(
            (int)$household->id,
            (int)$uploadModel->category_id,
            $uploadModel->subcategory_id !== null && (int)$uploadModel->subcategory_id > 0 ? (int)$uploadModel->subcategory_id : null
        );
        $preview = $service->parseForPreview($storagePath, $destination);

        $run = new ImportRuns();
        $run->household_id = (int)$household->id;
        $run->category_id = (int)$destination['category_id'];
        $run->subcategory_id = $destination['subcategory_id'] !== null ? (int)$destination['subcategory_id'] : null;
        $run->import_format = ImportRuns::FORMAT_ROW_TEMPLATE;
        $run->source_filename = (string)$uploadModel->file->name;
        $run->source_hash = $sourceHash;
        $run->storage_path = $storagePath;
        $run->file_size = (int)($uploadModel->file->size ?? 0);
        $run->mime_type = (string)($uploadModel->file->type ?? '');
        $run->status = empty($preview['errors']) ? ImportRuns::STATUS_PREVIEW : ImportRuns::STATUS_FAILED;
        $run->rows_total = (int)($preview['summary']['rows_total'] ?? 0);
        $run->rows_created = 0;
        $run->rows_skipped = 0;
        $run->errors_json = Json::encode([
            'errors' => $preview['errors'],
            'warnings' => $preview['warnings'],
        ], JSON_UNESCAPED_UNICODE);
        $run->created_by = Yii::$app->user->id !== null ? (int)Yii::$app->user->id : null;
        $run->created_at = time();

        if (!$run->save()) {
            @unlink($storagePath);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to register import run.'));
            return $this->redirect(['index']);
        }

        $this->writePreviewStage($run, $preview);

        if ($run->status === ImportRuns::STATUS_FAILED) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Upload completed, but file has blocking errors.'));
        } else {
            Yii::$app->session->setFlash('success', Yii::t('app', 'File uploaded. Preview ready.'));
        }

        return $this->redirect(['preview', 'id' => $run->id]);
    }

    public function actionPreview(int $id)
    {
        $this->prepareLongRunningAction();
        $household = $this->resolveCurrentHousehold();
        $run = $this->findRun((int)$household->id, $id);
        $meta = $this->decodeRunMeta((string)$run->errors_json);

        $rows = [];
        $pager = null;
        $summary = [
            'rows_total' => (int)$run->rows_total,
            'amount_total' => 0.0,
        ];
        $warnings = $meta['warnings'];
        $errors = $meta['errors'];
        if (is_string($run->storage_path) && $run->storage_path !== '' && is_file($run->storage_path)) {
            $preview = $this->loadOrBuildRowTemplatePreview($household, $run);
            $rows = $preview['rows'];
            $summary = $preview['summary'];
            $warnings = $preview['warnings'];
            $errors = $preview['errors'];
        } else {
            $errors[] = Yii::t('app', 'Staged file not found for this import run.');
        }

        $rowsCount = count($rows);
        $pageSize = $this->resolvePreviewPageSize();
        $pager = new Pagination([
            'totalCount' => $rowsCount,
            'pageSize' => $pageSize,
            'pageSizeLimit' => [1, self::PREVIEW_PAGE_SIZE_MAX],
            'params' => array_merge(Yii::$app->request->get(), ['id' => $run->id]),
        ]);
        $previewRows = array_slice($rows, $pager->offset, $pager->limit);

        return $this->render('preview', [
            'household' => $household,
            'run' => $run,
            'summary' => $summary,
            'previewRows' => $previewRows,
            'pager' => $pager,
            'pageSize' => $pageSize,
            'allRowsCount' => $rowsCount,
            'isTruncated' => $rowsCount > self::PREVIEW_PAGE_SIZE_MAX,
            'warnings' => array_values(array_unique($warnings)),
            'errors' => array_values(array_unique($errors)),
            'previewMode' => (string)$run->import_format,
            'runDestination' => $this->buildRunDestinationLabel((int)$household->id, $run),
            'canManageImports' => $this->canManageImports(),
        ]);
    }

    public function actionImport(int $id)
    {
        $this->prepareLongRunningAction();
        $this->ensureImportPrivilege();

        $household = $this->resolveCurrentHousehold();
        $run = $this->findRun((int)$household->id, $id);

        if ($run->status === ImportRuns::STATUS_IMPORTED) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'This file was already imported.'));
            return $this->redirect(['preview', 'id' => $run->id]);
        }

        if (!is_string($run->storage_path) || $run->storage_path === '' || !is_file($run->storage_path)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Staged file not found.'));
            return $this->redirect(['preview', 'id' => $run->id]);
        }

        $service = new BudgetTemplateImportService();
        $preview = $this->loadOrBuildRowTemplatePreview($household, $run);

        if (!empty($preview['errors'])) {
            $run->status = ImportRuns::STATUS_FAILED;
            $run->errors_json = Json::encode([
                'errors' => $preview['errors'],
                'warnings' => $preview['warnings'],
            ], JSON_UNESCAPED_UNICODE);
            $run->save(false);

            Yii::$app->session->setFlash('error', Yii::t('app', 'Import blocked: fix file errors first.'));
            return $this->redirect(['preview', 'id' => $run->id]);
        }

        $result = $service->importRows($run, $preview['rows'], (int)$household->id, Yii::$app->user->id !== null ? (int)Yii::$app->user->id : null);

        if (!empty($result['errors'])) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Import completed with errors.'));
        } else {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Import completed: {created} created, {skipped} skipped.', [
                'created' => (int)$result['rows_created'],
                'skipped' => (int)$result['rows_skipped'],
            ]));
        }

        return $this->redirect(['preview', 'id' => $run->id]);
    }

    private function findRun(int $householdId, int $id): ImportRuns
    {
        $run = ImportRuns::findOne([
            'id' => $id,
            'household_id' => $householdId,
        ]);

        if ($run === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Import run not found.'));
        }

        return $run;
    }

    private function canManageImports(): bool
    {
        return Yii::$app->privilegeRole->can('tenantAdmin');
    }

    private function ensureImportPrivilege(): void
    {
        if ($this->canManageImports()) {
            return;
        }

        throw new ForbiddenHttpException(Yii::t('app', 'You are not allowed to upload or import files.'));
    }

    /**
     * @param string $json
     * @return array{errors:array<int,string>,warnings:array<int,string>}
     */
    private function decodeRunMeta(string $json): array
    {
        if ($json === '') {
            return ['errors' => [], 'warnings' => []];
        }

        try {
            $decoded = Json::decode($json);
        } catch (\Throwable $e) {
            return ['errors' => [], 'warnings' => []];
        }

        if (!is_array($decoded)) {
            return ['errors' => [], 'warnings' => []];
        }

        $errors = isset($decoded['errors']) && is_array($decoded['errors']) ? array_values($decoded['errors']) : [];
        $warnings = isset($decoded['warnings']) && is_array($decoded['warnings']) ? array_values($decoded['warnings']) : [];

        return ['errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, array<string, mixed>>>, 2: int|null}
     */
    private function buildCategorySelectors(int $householdId): array
    {
        $macros = BudgetCategories::find()
            ->household($householdId)
            ->andWhere(['parent_id' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->all();

        $subcategories = BudgetCategories::find()
            ->household($householdId)
            ->andWhere(['is not', 'parent_id', null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->asArray()
            ->all();

        $categoryOptions = [];
        $defaultCategoryId = null;
        foreach ($macros as $macro) {
            $categoryOptions[(int)$macro->id] = (string)$macro->name;
            if ($defaultCategoryId === null) {
                $defaultCategoryId = (int)$macro->id;
            }
        }

        $subcategoryMap = [];
        foreach ($subcategories as $subcategory) {
            $parentId = (int)$subcategory['parent_id'];
            $subcategoryMap[$parentId][] = [
                'id' => (int)$subcategory['id'],
                'name' => (string)$subcategory['name'],
            ];
        }

        return [$categoryOptions, $subcategoryMap, $defaultCategoryId];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDestinationContext(int $householdId, int $categoryId, ?int $subcategoryId): array
    {
        $category = BudgetCategories::find()
            ->where([
                'id' => $categoryId,
                'household_id' => $householdId,
            ])
            ->one();

        if ($category === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Macro area not found.'));
        }

        $subcategory = null;
        if ($subcategoryId !== null) {
            $subcategory = BudgetCategories::find()
                ->where([
                    'id' => $subcategoryId,
                    'household_id' => $householdId,
                    'parent_id' => $categoryId,
                ])
                ->one();

            if ($subcategory === null) {
                throw new NotFoundHttpException(Yii::t('app', 'Subcategory not found.'));
            }
        }

        return [
            'category_id' => (int)$category->id,
            'subcategory_id' => $subcategory !== null ? (int)$subcategory->id : null,
            'category_name' => (string)$category->name,
            'subcategory_name' => $subcategory !== null ? (string)$subcategory->name : null,
            'type' => (string)$category->type,
        ];
    }

    private function buildRunDestinationLabel(int $householdId, ImportRuns $run): string
    {
        if ((int)($run->category_id ?? 0) <= 0) {
            return '';
        }

        $category = BudgetCategories::find()
            ->where([
                'id' => (int)$run->category_id,
                'household_id' => $householdId,
            ])
            ->one();

        if ($category === null) {
            return '';
        }

        $label = (string)$category->name;
        if ((int)($run->subcategory_id ?? 0) > 0) {
            $subcategory = BudgetCategories::find()
                ->where([
                    'id' => (int)$run->subcategory_id,
                    'household_id' => $householdId,
                    'parent_id' => (int)$category->id,
                ])
                ->one();
            if ($subcategory !== null) {
                $label .= ' / ' . (string)$subcategory->name;
            }
        }

        return $label;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadOrBuildRowTemplatePreview(Households $household, ImportRuns $run): array
    {
        $stagedPreview = $this->readPreviewStage($run);
        if ($stagedPreview !== null) {
            return $stagedPreview;
        }

        $service = new BudgetTemplateImportService();
        $destination = $this->buildDestinationContext(
            (int)$household->id,
            (int)($run->category_id ?? 0),
            $run->subcategory_id !== null ? (int)$run->subcategory_id : null
        );
        $preview = $service->parseForPreview((string)$run->storage_path, $destination);
        $this->writePreviewStage($run, $preview);

        return $preview;
    }

    /**
     * @param array<string, mixed> $preview
     */
    private function writePreviewStage(ImportRuns $run, array $preview): void
    {
        $path = $this->getPreviewStagePath($run);
        if ($path === null) {
            return;
        }

        $payload = [
            'summary' => $preview['summary'] ?? [],
            'warnings' => $preview['warnings'] ?? [],
            'errors' => $preview['errors'] ?? [],
            'rows' => $preview['rows'] ?? [],
        ];

        $json = Json::encode($payload, JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            return;
        }

        FileHelper::createDirectory(dirname($path), 0775, true);
        @file_put_contents($path, $json, LOCK_EX);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readPreviewStage(ImportRuns $run): ?array
    {
        $path = $this->getPreviewStagePath($run);
        if ($path === null || !is_file($path)) {
            return null;
        }

        $json = @file_get_contents($path);
        if (!is_string($json) || $json === '') {
            return null;
        }

        try {
            $decoded = Json::decode($json);
        } catch (\Throwable $e) {
            return null;
        }

        if (!is_array($decoded)) {
            return null;
        }

        return [
            'summary' => isset($decoded['summary']) && is_array($decoded['summary']) ? $decoded['summary'] : [],
            'warnings' => isset($decoded['warnings']) && is_array($decoded['warnings']) ? array_values($decoded['warnings']) : [],
            'errors' => isset($decoded['errors']) && is_array($decoded['errors']) ? array_values($decoded['errors']) : [],
            'rows' => isset($decoded['rows']) && is_array($decoded['rows']) ? array_values($decoded['rows']) : [],
        ];
    }

    private function getPreviewStagePath(ImportRuns $run): ?string
    {
        if (!is_string($run->storage_path) || $run->storage_path === '') {
            return null;
        }

        return $run->storage_path . '.preview.json';
    }

    private function resolvePreviewPageSize(): int
    {
        $pageSize = (int)Yii::$app->request->get('per-page', self::PREVIEW_PAGE_SIZE_DEFAULT);
        if ($pageSize < 1) {
            $pageSize = self::PREVIEW_PAGE_SIZE_DEFAULT;
        }

        return min($pageSize, self::PREVIEW_PAGE_SIZE_MAX);
    }

    private function normalizeKey(string $value): string
    {
        $value = trim($this->toLower($value));
        if ($value === '') {
            return '';
        }

        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($transliterated !== false) {
            $value = $transliterated;
        }

        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        $value = trim((string)$value);
        $value = preg_replace('/\s+/', ' ', $value);

        return (string)$value;
    }

    private function prepareLongRunningAction(): void
    {
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '1024M');
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
    }

    private function toLower(string $value): string
    {
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($value, 'UTF-8');
        }

        return strtolower($value);
    }
}
