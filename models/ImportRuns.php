<?php

namespace app\models;

use Yii;

class ImportRuns extends \yii\db\ActiveRecord
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PREVIEW = 'preview';
    public const STATUS_IMPORTED = 'imported';
    public const STATUS_FAILED = 'failed';

    public const FORMAT_ROW_TEMPLATE = 'row-template';

    public static function tableName()
    {
        return 'import_runs';
    }

    public function rules()
    {
        return [
            [['household_id'], 'required'],
            [['household_id', 'category_id', 'subcategory_id', 'rows_total', 'rows_created', 'rows_skipped', 'started_at', 'completed_at', 'created_by', 'created_at', 'file_size'], 'integer'],
            [['errors_json'], 'string'],
            [['source_filename'], 'string', 'max' => 255],
            [['source_hash'], 'string', 'max' => 64],
            [['storage_path'], 'string', 'max' => 512],
            [['mime_type'], 'string', 'max' => 120],
            [['import_format'], 'string', 'max' => 32],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'household_id' => Yii::t('app', 'Household'),
            'category_id' => Yii::t('app', 'Macro area'),
            'subcategory_id' => Yii::t('app', 'Subcategory'),
            'import_format' => Yii::t('app', 'Import format'),
            'source_filename' => Yii::t('app', 'Source file'),
            'source_hash' => Yii::t('app', 'Source hash'),
            'storage_path' => Yii::t('app', 'Staging path'),
            'file_size' => Yii::t('app', 'File size'),
            'mime_type' => Yii::t('app', 'MIME type'),
            'status' => Yii::t('app', 'Status'),
            'rows_total' => Yii::t('app', 'Rows total'),
            'rows_created' => Yii::t('app', 'Rows created'),
            'rows_skipped' => Yii::t('app', 'Rows skipped'),
            'errors_json' => Yii::t('app', 'Errors'),
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_PENDING => Yii::t('app', 'Pending'),
            self::STATUS_PREVIEW => Yii::t('app', 'Preview'),
            self::STATUS_IMPORTED => Yii::t('app', 'Imported'),
            self::STATUS_FAILED => Yii::t('app', 'Failed'),
        ];
    }

    public static function getFormatOptions(): array
    {
        return [
            self::FORMAT_ROW_TEMPLATE => Yii::t('app', 'Row template'),
        ];
    }

    public static function find()
    {
        return new \app\models\query\ImportRunsQuery(get_called_class());
    }

    public function getCategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'category_id']);
    }

    public function getSubcategory()
    {
        return $this->hasOne(BudgetCategories::class, ['id' => 'subcategory_id']);
    }
}
