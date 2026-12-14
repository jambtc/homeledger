<?php

namespace app\controllers;

use Yii;
use app\models\Users;
use app\models\Roles;
use app\models\search\UsersSearch;
use app\models\forms\UserAddAdminForm;
use app\models\forms\UserChangeNameForm;
use app\models\forms\ResetPasswordForm;
use app\components\Log;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;
use yii\web\Cookie;
use yii\web\NotFoundHttpException;

class UsersController extends BaseController
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete'           => ['POST'],
                    'cancel-deletion'  => ['POST'],
                ],
            ],
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['me', 'view', 'change-css-mode', 'change-collapsed', 'change-password', 'change-name', 'request-deletion', 'cancel-deletion'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'actions' => ['index', 'create', 'update', 'disable', 'enable', 'delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            return Yii::$app->privilegeRole->can('householder');
                        },
                    ],
                ],
                'denyCallback' => fn() => $this->denyAccess(),
            ],
        ];
    }

    public function actionChangeCssMode()
    {
        if (Yii::$app->request->cookies->has(Yii::$app->params['darkmodeCookieName'])) {
            $cookie = new Cookie([
                'name' => Yii::$app->params['darkmodeCookieName'],
                'value' => null,
                'expire' => time() - 3600,
            ]);
        } else {
            $cookie = new Cookie([
                'name' => Yii::$app->params['darkmodeCookieName'],
                'value' => \yii\helpers\Json::encode([
                    'body' => 'dark-mode',
                    'navbar' => 'navbar-dark',
                    'sidebar' => 'sidebar-dark-primary',
                ]),
                'expire' => time() + 3600 * 24 * 365,
            ]);
        }

        Yii::$app->response->cookies->add($cookie);
        return true;
    }

    public function actionChangeCollapsed()
    {
        if (Yii::$app->request->cookies->has(Yii::$app->params['collapsedCookieName'])) {
            $cookie = new Cookie([
                'name' => Yii::$app->params['collapsedCookieName'],
                'value' => null,
                'expire' => time() - 3600,
            ]);
        } else {
            $cookie = new Cookie([
                'name' => Yii::$app->params['collapsedCookieName'],
                'value' => \yii\helpers\Json::encode([
                    'body' => 'sidebar-collapse',
                ]),
                'expire' => time() + 3600 * 24 * 365,
            ]);
        }

        Yii::$app->response->cookies->add($cookie);
        return true;
    }

    public function actionIndex()
    {
        $searchModel = new UsersSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->sort->defaultOrder = ['created_at' => SORT_DESC];
        $dataProvider->pagination->pageSize = 10;

        if (!Yii::$app->privilegeRole->isSysadmin()) {
            $dataProvider->query->andWhere([
                'or',
                ['users.id' => Yii::$app->user->id],
                ['<', 'roles.level', Yii::$app->user->identity->role->level],
            ]);
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findAccessibleUserModel($id),
        ]);
    }

    public function actionMe()
    {
        return $this->render('view', [
            'model' => $this->findModel(Yii::$app->user->id),
        ]);
    }

    public function actionCreate()
    {
        $model = new UserAddAdminForm();
        if (!Yii::$app->privilegeRole->isSysadmin()) {
            $model->role_id = $this->getDefaultTenantUserRoleId();
        }

        if ($model->load(Yii::$app->request->post())) {
            if (!Yii::$app->privilegeRole->isSysadmin()) {
                $model->role_id = $this->getDefaultTenantUserRoleId();
            }
            $this->ensureManageableRole($model->role_id);
            if (!$model->hasErrors() && $user = $model->signup()) {
                $message_log = Yii::t('app', 'User {user} has created the item {item} #{id}', [
                    'user' => Yii::$app->user->identity->username,
                    'item' => Yii::$app->controller->id,
                    'id' => $user->id,
                ]);
                Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
                Yii::$app->session->setFlash('success', $message_log);
                return $this->redirect(['view', 'id' => $user->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'role_list' => $this->getAssignableRoleList(),
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findManageableUserModel($id);

        if ($model->load(Yii::$app->request->post())) {
            $this->ensureManageableRole($model->role_id);
            if ($model->save()) {
                $message_log = Yii::t('app', 'User {user} has updated the item {item} #{id}', [
                    'user' => Yii::$app->user->identity->username,
                    'item' => Yii::$app->controller->id,
                    'id' => $model->id,
                ]);
                Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
                Yii::$app->session->setFlash('success', $message_log);
                return $this->redirect(['view', 'id' => $id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'role_list' => $this->getAssignableRoleList(),
        ]);
    }

    public function actionChangePassword($id)
    {
        $user = $this->findPersonalUserModel($id);
        $user->generatePasswordResetToken();
        $user->save();

        try {
            $model = new ResetPasswordForm($user->activationCode);
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'New password saved.'));
            $message_log = Yii::t('app', 'User {user} has changed the password of item {item} #{id}', [
                'user' => Yii::$app->user->identity->username,
                'item' => Yii::$app->controller->id,
                'id' => $user->id,
            ]);
            Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
            return $this->redirect($this->getUserReturnRoute($user));
        }

        return $this->render('change-password', [
            'model' => $model,
            'user' => $user,
        ]);
    }

    public function actionChangeName($id)
    {
        $user = $this->findPersonalUserModel($id);
        $model = new UserChangeNameForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->updateName($user)) {
            $message_log = Yii::t('app', 'User {user} has updated the item {item} #{id}', [
                'user' => Yii::$app->user->identity->username,
                'item' => Yii::$app->controller->id,
                'id' => $user->id,
            ]);
            Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
            Yii::$app->session->setFlash('success', $message_log);
            return $this->redirect($this->getUserReturnRoute($user));
        }

        $model->first_name = $user->first_name;
        $model->last_name = $user->last_name;

        return $this->render('change-name', [
            'model' => $model,
            'user' => $user,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findManageableUserModel($id);

        if ((int)$model->id === (int)Yii::$app->user->id) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'You cannot delete your own account.'));
            return $this->redirect(['index']);
        }

        $message_log = Yii::t('app', 'User {user} has deleted the item {item} #{id}', [
            'user' => Yii::$app->user->identity->username,
            'item' => Yii::$app->controller->id,
            'id' => $model->id,
        ]);
        Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
        Yii::$app->session->setFlash('success', $message_log);

        $model->delete();
        return $this->redirect(['index']);
    }

    public function actionEnable($id)
    {
        $model = $this->findManageableUserModel($id);
        $model->is_active = Users::STATUS_ACCOUNT_ACTIVE;
        $model->save();

        $message_log = Yii::t('app', 'User {user} has enabled user #{id}', [
            'user' => Yii::$app->user->identity->username,
            'id' => $model->id,
        ]);
        Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
        Yii::$app->session->setFlash('success', $message_log);

        return $this->redirect(['view', 'id' => $id]);
    }

    public function actionDisable($id)
    {
        $model = $this->findManageableUserModel($id);
        $model->is_active = Users::STATUS_ACCOUNT_BLOCKED;
        $model->save();

        $message_log = Yii::t('app', 'User {user} has disabled the user #{id}', [
            'user' => Yii::$app->user->identity->username,
            'id' => $model->id,
        ]);
        Log::save(Yii::$app->controller->id, Yii::$app->controller->action->id, $message_log);
        Yii::$app->session->setFlash('success', $message_log);

        return $this->redirect(['view', 'id' => $id]);
    }

    protected function findModel($id)
    {
        if (($model = Users::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }

    private function findAccessibleUserModel($id): Users
    {
        $model = $this->findModel($id);

        if (Yii::$app->privilegeRole->isSysadmin()) {
            return $model;
        }
        if ((int)$model->id === (int)Yii::$app->user->id) {
            return $model;
        }
        if (
            Yii::$app->privilegeRole->can('householder')
            && (int)$model->household_id === (int)Yii::$app->user->identity->household_id
            && (int)$model->privilege->level < (int)Yii::$app->user->identity->privilege->level
        ) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }

    private function findManageableUserModel($id): Users
    {
        $model = $this->findAccessibleUserModel($id);

        if (
            !Yii::$app->privilegeRole->isSysadmin()
            && (
                (int)$model->household_id !== (int)Yii::$app->user->identity->household_id
                || (int)$model->privilege->level >= (int)Yii::$app->user->identity->privilege->level
            )
        ) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }

        return $model;
    }

    private function findPersonalUserModel($id): Users
    {
        $model = $this->findModel($id);

        if (Yii::$app->privilegeRole->isSysadmin() || (int)$model->id === (int)Yii::$app->user->id) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }

    private function ensureManageableRole(?int $roleId): void
    {
        if (Yii::$app->privilegeRole->isSysadmin() || $roleId === null) {
            return;
        }

        $role = Roles::findOne($roleId);
        if ($role === null || (int)$role->level !== \app\rbac\PrivilegeRole::USER) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
        }
    }

    private function getAssignableRoleList(): array
    {
        if (Yii::$app->privilegeRole->isSysadmin()) {
            $roles = Roles::find()
                ->byLevelLowerThen(Yii::$app->user->identity->privilege->level)
                ->all();
            return ArrayHelper::map($roles, 'id', 'description');
        }

        $roles = Roles::find()
            ->andWhere(['level' => \app\rbac\PrivilegeRole::USER])
            ->all();
        return ArrayHelper::map($roles, 'id', 'description');
    }

    private function getDefaultTenantUserRoleId(): ?int
    {
        return Roles::find()
            ->select('id')
            ->andWhere(['level' => \app\rbac\PrivilegeRole::USER])
            ->scalar() ?: null;
    }

    private function getUserReturnRoute(Users $user): array
    {
        if ((int)$user->id === (int)Yii::$app->user->id) {
            return ['me'];
        }
        return ['view', 'id' => $user->id];
    }

    public function actionRequestDeletion()
    {
        $model = $this->findModel((int)Yii::$app->user->id);

        if (Yii::$app->request->isPost) {
            $model->requestDeletion();
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Your account is scheduled for deletion in 24 hours.'));
            return $this->redirect(['me']);
        }

        return $this->render('request-deletion', ['model' => $model]);
    }

    public function actionCancelDeletion()
    {
        $model = $this->findModel((int)Yii::$app->user->id);
        $model->cancelDeletion();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Account deletion cancelled.'));
        return $this->redirect(['me']);
    }
}
