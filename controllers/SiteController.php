<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\db\Expression;
use app\components\Crypt;
use app\components\Log;
use app\models\BudgetCategories;
use app\models\Transactions;
use app\models\Users;
use app\models\forms\LoginForm;
use app\models\forms\PasswordResetRequestForm;
use app\models\forms\ResetPasswordForm;
use app\models\forms\SignupCompanyAdminForm;
use app\models\forms\SignupWebmasterForm;

class SiteController extends BaseController
{
    public const PRIVACY_URL = 'https://jamprojects.it/privacy#homeledger';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['change-language', 'logout', 'dashboard'],
                'rules' => [
                    [
                        'actions' => ['change-language', 'logout', 'dashboard'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['get', 'post'],
                ],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
                'layout' => Yii::$app->user->isGuest ? 'login-page' : 'main',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    public function actionChangeLanguage()
    {
        if (Yii::$app->request->isPost) {
            $language = Yii::$app->request->post('language');
            if (in_array($language, ['en-US', 'it-IT', 'fr-FR', 'es-ES'])) {
                Yii::$app->language = $language;
                Yii::$app->response->cookies->add(new \yii\web\Cookie([
                    'name' => Yii::$app->params['languageCookieName'],
                    'value' => $language,
                    'httpOnly' => true,
                ]));
            }
        }
    }

    /**
     * The privacy notice lives on the JamProjects site, shared by all its apps.
     */
    public function actionPolicy()
    {
        $url = (string)(Yii::$app->params['privacy'] ?? '');
        if (!preg_match('#^https://#', $url)) {
            $url = self::PRIVACY_URL;
        }

        return $this->redirect($url);
    }

    public function actionIndex()
    {
        if (Yii::$app->user->isGuest) {
            // Public landing at the site root, so search engines index it instead of the login form.
            return $this->actionHowItWorks();
        }

        return $this->redirect(['site/dashboard']);
    }

    public function actionDashboard()
    {
        $currentYear = (int)date('Y');
        $selectedYear = $this->normalizeYear((string)Yii::$app->request->get('year', (string)$currentYear), $currentYear);
        $household = $this->resolveCurrentHousehold();
        $householdId = (int)$household->id;
        $currency = $household->currency ?? 'EUR';
        $yearStart = sprintf('%04d-01-01', $selectedYear);
        $yearEnd = sprintf('%04d-12-31', $selectedYear);

        $monthlySummary = [];
        $lastMonth = ($selectedYear === $currentYear) ? (int)date('n') : 12;
        for ($month = 1; $month <= $lastMonth; $month++) {
            $monthlySummary[$month] = [
                'month' => $month,
                'label' => $this->monthLabel($month),
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
            ];
        }

        $recentTransactions = [];
        $expenseByCategory = [];
        $availableYears = [$selectedYear];

        if ($householdId > 0) {
            $monthlyRows = Transactions::find()
                ->alias('t')
                ->select([
                    'month_num' => new Expression('MONTH(t.transaction_date)'),
                    'type' => 't.type',
                    'total' => new Expression('SUM(t.amount)'),
                ])
                ->innerJoin(['c' => BudgetCategories::tableName()], 'c.id = t.category_id')
                ->leftJoin(['sc' => BudgetCategories::tableName()], 'sc.id = t.subcategory_id')
                ->where([
                    't.household_id' => $householdId,
                    'c.is_active' => 1,
                ])
                ->andWhere(['or', ['t.subcategory_id' => null], ['sc.is_active' => 1]])
                ->andWhere(['between', 't.transaction_date', $yearStart, $yearEnd])
                ->groupBy([new Expression('MONTH(t.transaction_date)'), 't.type'])
                ->asArray()
                ->all();

            foreach ($monthlyRows as $row) {
                $monthNum = (int)($row['month_num'] ?? 0);
                if (!isset($monthlySummary[$monthNum])) {
                    continue;
                }
                $total = (float)($row['total'] ?? 0);
                if (($row['type'] ?? '') === Transactions::TYPE_INCOME) {
                    $monthlySummary[$monthNum]['income'] = $total;
                } elseif (($row['type'] ?? '') === Transactions::TYPE_EXPENSE) {
                    $monthlySummary[$monthNum]['expense'] = $total;
                }
            }

            foreach ($monthlySummary as $monthNum => $data) {
                $monthlySummary[$monthNum]['net'] = round($data['income'] - $data['expense'], 2);
            }

            $recentTransactions = Transactions::find()
                ->alias('t')
                ->with(['category', 'subcategory'])
                ->innerJoin(['c' => BudgetCategories::tableName()], 'c.id = t.category_id')
                ->leftJoin(['sc' => BudgetCategories::tableName()], 'sc.id = t.subcategory_id')
                ->where(['t.household_id' => $householdId, 'c.is_active' => 1])
                ->andWhere(['or', ['t.subcategory_id' => null], ['sc.is_active' => 1]])
                ->andWhere(['between', 't.transaction_date', $yearStart, $yearEnd])
                ->orderBy(['t.transaction_date' => SORT_DESC, 't.id' => SORT_DESC])
                ->limit(10)
                ->all();

            $expenseByCategory = Transactions::find()
                ->alias('t')
                ->select(['label' => 'c.name', 'total' => new Expression('SUM(t.amount)')])
                ->innerJoin(['c' => BudgetCategories::tableName()], 'c.id = t.category_id')
                ->leftJoin(['sc' => BudgetCategories::tableName()], 'sc.id = t.subcategory_id')
                ->where(['t.household_id' => $householdId, 't.type' => Transactions::TYPE_EXPENSE, 'c.is_active' => 1])
                ->andWhere(['or', ['t.subcategory_id' => null], ['sc.is_active' => 1]])
                ->andWhere(['between', 't.transaction_date', $yearStart, $yearEnd])
                ->groupBy(['t.category_id', 'c.name'])
                ->orderBy(['total' => SORT_DESC])
                ->limit(8)
                ->asArray()
                ->all();

            $yearRows = Transactions::find()
                ->alias('t')
                ->select(['year_value' => new Expression('YEAR(t.transaction_date)')])
                ->innerJoin(['c' => BudgetCategories::tableName()], 'c.id = t.category_id')
                ->leftJoin(['sc' => BudgetCategories::tableName()], 'sc.id = t.subcategory_id')
                ->where(['t.household_id' => $householdId, 'c.is_active' => 1])
                ->andWhere(['or', ['t.subcategory_id' => null], ['sc.is_active' => 1]])
                ->groupBy([new Expression('YEAR(t.transaction_date)')])
                ->orderBy(['year_value' => SORT_DESC])
                ->asArray()
                ->all();

            $availableYears = array_values(array_unique(array_map(
                static fn(array $row): int => (int)($row['year_value'] ?? 0),
                $yearRows
            )));
            $availableYears = array_values(array_filter($availableYears, static fn(int $year): bool => $year > 0));

            if (!in_array($selectedYear, $availableYears, true)) {
                $availableYears[] = $selectedYear;
            }
            rsort($availableYears, SORT_NUMERIC);
        }

        $monthlySummary = array_values($monthlySummary);
        $totalIncome = (float)array_sum(array_column($monthlySummary, 'income'));
        $totalExpense = (float)array_sum(array_column($monthlySummary, 'expense'));
        $netBalance = round($totalIncome - $totalExpense, 2);

        return $this->render('dashboard', [
            'household' => $household,
            'currency' => $currency,
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
            'monthlySummary' => $monthlySummary,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => $netBalance,
            'recentTransactions' => $recentTransactions,
            'expenseByCategory' => $expenseByCategory,
            'accountBalance' => (new \app\components\AccountBalanceService())->summary($householdId),
        ]);
    }

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/index']);
        }

        if (Users::find()->count() === 0) {
            return $this->redirect(['site/setup']);
        }

        $this->layout = 'login-page';

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $message_log = Yii::t('app', 'User {user} has logged in.', [
                'user' => Yii::$app->user->identity->username,
            ]);
            Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
            return $this->redirect(['site/index']);
        }

        $model->password = '';
        return $this->render('landing-login', ['model' => $model]);
    }

    public function actionLogout()
    {
        $message_log = Yii::t('app', 'User {user} has logged out.', [
            'user' => Yii::$app->user->identity->username,
        ]);
        Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);

        Yii::$app->user->logout();
        return $this->redirect(['site/login']);
    }

    public function actionSignup()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }

        if (!SignupWebmasterForm::usersExist()) {
            return $this->redirect(['site/setup']);
        }

        return $this->redirect(['site/register']);
    }

    public function actionSetup()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }

        if (Users::find()->count() > 0) {
            return $this->redirect(['site/login']);
        }

        $this->layout = 'login-page';
        $model = new SignupWebmasterForm();

        if ($this->request->isPost && $model->load($this->request->post())) {
            if ($model->signup()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Account registered successfully. You can now login to application.'));
                return $this->redirect(['/site/login']);
            }
        }

        return $this->render('landing-signup-webmaster', ['model' => $model]);
    }

    public function actionRegister()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }

        if (!SignupWebmasterForm::usersExist()) {
            return $this->redirect(['site/setup']);
        }

        $this->layout = 'login-page';
        $model = new SignupCompanyAdminForm();

        if ($this->request->isPost && $model->load($this->request->post())) {
            if ($model->signup()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Account registered successfully. You can now login to application.'));
                return $this->redirect(['/site/login']);
            }
        }

        return $this->render('landing-signup-admin', ['model' => $model]);
    }

    public function actionWebmasterSignup()
    {
        return $this->redirect(['site/setup'], 301);
    }

    public function actionAdminSignup()
    {
        return $this->redirect(['site/register'], 301);
    }

    public function actionForgotPassword()
    {
        $this->layout = 'login-page';
        $model = new PasswordResetRequestForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->sendEmail();
            Yii::$app->session->setFlash('success', Yii::t('app', 'If your account exists and is enabled you will receive a mail. Check it for further instructions.'));
            return $this->redirect(['/site/login']);
        }

        return $this->render('landing-requestPasswordReset', ['model' => $model]);
    }

    public function actionResetPassword($token)
    {
        $this->layout = 'login-page';

        try {
            $model = new ResetPasswordForm($token);
        } catch (\yii\base\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'New password saved.'));
            return $this->redirect(['/site/login']);
        }

        return $this->render('landing-resetPassword', ['model' => $model]);
    }

    public function actionActivate($id, $sign)
    {
        $this->layout = 'login-page';

        $id_decrypted = Crypt::decrypt($id);
        $user = Users::findOne($id_decrypted);

        if ($user === null) {
            Yii::$app->session->setFlash('warning', Yii::t('app', '<strong>Error 8503</strong> Your account doesn\'t exist. You need to register again.'));
            return $this->redirect(['/site/login']);
        }

        $diff = time() - (int)substr($user->activationCode, 0, 10);
        if ($diff > Yii::$app->params['nonce.timeout']) {
            if ($user->is_active == Users::STATUS_ACCOUNT_INSERTED) {
                $user->delete();
            }
            Yii::$app->session->setFlash('warning', Yii::t('app', '<strong>Error 8501</strong> The activation time has expired. You need to register again.'));
            return $this->redirect(['/site/login']);
        }

        $signature = base64_encode(hash_hmac(
            'sha512',
            hash('sha256', $user->activationCode . $user->authKey, true),
            base64_decode($user->authKey),
            true
        ));

        if (!hash_equals($signature, $sign)) {
            if ($user->is_active == Users::STATUS_ACCOUNT_INSERTED) {
                $user->delete();
            }
            Yii::$app->session->setFlash('warning', Yii::t('app', '<strong>Error 8502</strong> Invalid activation signature. You need to register again.'));
            return $this->redirect(['/site/login']);
        }

        $user->activationCode = null;
        $user->is_active = Users::STATUS_ACCOUNT_ACTIVE;
        $user->save(false);

        Yii::$app->session->setFlash('success', Yii::t('app', 'You have successfully activated your account.'));
        return $this->redirect(['/site/login']);
    }

    private function normalizeYear(string $value, int $fallback): int
    {
        $year = (int)$value;
        return ($year >= 2000 && $year <= (int)date('Y') + 5) ? $year : $fallback;
    }

    private function monthLabel(int $month): string
    {
        return str_pad((string)$month, 2, '0', STR_PAD_LEFT);
    }

    public function actionHowItWorks()
    {
        $this->layout = 'login-page';
        return $this->render('how-it-works');
    }

    protected function findModel($id)
    {
        $model = Users::findOne($id);
        if ($model !== null) {
            return $model;
        }
        throw new NotFoundHttpException(Yii::t('app', 'The requested user does not exist.'));
    }
}
