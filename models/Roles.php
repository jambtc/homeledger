<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "roles".
 *
 * @property int $id
 * @property string $description
 * @property int $level
 */
class Roles extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'roles';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['description', 'level'], 'required'],
            [['level'], 'integer'],
            [['description'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'description' => Yii::t('app', 'Description'),
            'level' => Yii::t('app', 'Level'),
        ];
    }

    /**
     * {@inheritdoc}
     * @return \app\models\query\RolesQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new \app\models\query\RolesQuery(get_called_class());
    }
}
