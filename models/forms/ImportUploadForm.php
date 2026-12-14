<?php

declare(strict_types=1);

namespace app\models\forms;

use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class ImportUploadForm extends Model
{
    public const MAX_FILE_SIZE = 10485760; // 10MB

    /** @var UploadedFile|null */
    public $file;
    public $category_id;
    public $subcategory_id;

    public function rules(): array
    {
        return [
            [['file', 'category_id'], 'required'],
            [['category_id', 'subcategory_id'], 'integer'],
            [
                ['file'],
                'file',
                'extensions' => ['xlsx', 'xls', 'csv'],
                'checkExtensionByMimeType' => false,
                'maxSize' => self::MAX_FILE_SIZE,
                'tooBig' => Yii::t('app', 'File too large. Max 10 MB.'),
                'wrongExtension' => Yii::t('app', 'Only .xlsx, .xls or .csv files are allowed.'),
            ],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'file' => Yii::t('app', 'Import file'),
            'category_id' => Yii::t('app', 'Macro area'),
            'subcategory_id' => Yii::t('app', 'Subcategory'),
        ];
    }
}
