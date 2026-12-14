<?php

namespace app\models\forms;

use Yii;
use yii\base\InvalidArgumentException;
use yii\base\Model;
use app\models\Users;

/**
 * change name reset form
 */
class UserChangeNameForm extends Model
{
    public $first_name;
    public $last_name;


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['first_name', 'last_name'], 'required'],
            [['first_name', 'last_name'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'first_name' => Yii::t('app', 'First Name'),
            'last_name' => Yii::t('app', 'Last Name'),
        ];
    }

    public function updateName($user)
    {
        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;

        return $user->save(false);
    }
    
}
