<?php

namespace app\models\forms;

use Yii;
use yii\base\Model;
use app\models\Users;

/**
 * LoginForm is the model behind the login form.
 *
 * @property-read User|null $user This property is read-only.
 *
 */
class LoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    /** True when the password is right but the account still waits for email activation. */
    public bool $pendingActivation = false;

    private $_user = null;


    /**
     * @return array the validation rules.
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();
            // echo "<pre>".var_dump($user->isActive())."</pre>";exit;


            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, Yii::t('app','Incorrect username or password.'));
            } else if ((int)$user->is_active === Users::STATUS_ACCOUNT_INSERTED) {
                $this->pendingActivation = true;
                $this->addError($attribute, Yii::t('app', 'Your account is not activated yet. Open the link in the email we sent you.'));
            } else if (!$user->isActive()) {
                $this->addError($attribute, Yii::t('app','User is not active.'));
            } 
            // // ogni utente deve essere autorizzato dall'admin ma l'autorizzazione
            // dipende se l'utente ha caricato i documenti e questi siano coerenti con quanto dichiarato.
            // Pertanto è necessario fargli effettuare il login
            // L'utente senza autorizzazione non potrà eseguire operazioni sul portale, anche se effettua il login

            // else if (!$user->validateAuthorization()) {
            //     $this->addError($attribute, Yii::t('app', 'User is not authorized.'));
            // }
        }
    }

    /**
     * Logs in a user using the provided username and password.
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        if ($this->validate()) {
            $this->_user->save();
            Yii::$app->user->login($this->_user, 3600 * 24 * 30);

            unset($this->_user['password']);
            
            return $this->_user;
        }
        // echo "<pre>" . print_r($this->getErrors(), true) . "</pre>";
        // exit;
        return false;
    }

    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    public function getUser()
    {
        if ($this->_user === null) {
            $this->_user = Users::findByUsername($this->username);
        }

        return $this->_user;
    }
}
