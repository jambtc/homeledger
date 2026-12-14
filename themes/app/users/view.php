<?php

use yii\helpers\ArrayHelper;
use app\assets\UsersAsset;
use app\components\languageSwitcher;
use app\models\Roles;
use app\models\Users;
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\Users */

$this->title = Yii::t('app', 'Profile');
$this->params['breadcrumbs'][] = $this->title;

UsersAsset::register($this);

$isOwnProfile = (int)$model->id === (int)Yii::$app->user->identity->id;
$status = $model->getBadgeStatusList();
$initials = mb_strtoupper(mb_substr($model->first_name, 0, 1) . mb_substr($model->last_name, 0, 1));
?>

<!-- Hero -->
<div class="profile-hero">
    <div class="profile-avatar"><?= Html::encode($initials) ?></div>
    <div class="profile-name"><?= Html::encode($model->first_name . ' ' . $model->last_name) ?></div>
    <?php if (strpos($model->email, '@fakemail.com') === false): ?>
        <div class="profile-email"><?= Html::encode($model->email) ?></div>
    <?php endif; ?>
    <div class="text-muted small mt-1"><?= Html::encode($model->privilege->description) ?></div>
    <div class="mt-2"><?= $status[$model->is_active] ?></div>
</div>

<?php if ($isOwnProfile): ?>

    <div class="row">
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-green"><i class="fas fa-user-edit"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Name') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Update your display name') ?></div>
                <?= Html::a(Yii::t('app', 'Change'), ['change-name', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-amber"><i class="fas fa-lock"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Password') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Update your password') ?></div>
                <?= Html::a(Yii::t('app', 'Change'), ['change-password', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-blue"><i class="fas fa-globe"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Language') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Choose your language') ?></div>
                <?= languageSwitcher::Widget() ?>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="profile-card" id="profile-install-card">
                <div class="profile-card-icon pci-purple"><i class="fas fa-download"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Install App') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Add HomeLedger to your home screen') ?></div>
                <button onclick="saveOnDesktop(); return false;" class="btn btn-sm btn-outline-primary" id="profile-install-btn" style="display:none;">
                    <?= Yii::t('app', 'Install') ?>
                </button>
                <span id="profile-install-done" class="text-muted" style="font-size:0.82rem;">
                    <i class="fas fa-check-circle text-success me-1"></i> <?= Yii::t('app', 'Already installed') ?>
                </span>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-green"><i class="fas fa-envelope-open-text"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Email Import') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Configure your IMAP mailbox for automatic import') ?></div>
                <?= Html::a(Yii::t('app', 'Configure'), ['/imap-settings/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>

        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-blue"><i class="fab fa-telegram-plane"></i></div>
                <div class="profile-card-title">Telegram</div>
                <div class="profile-card-desc">
                    <?php if ($model->isTelegramConfigured()): ?>
                        <span class="badge <?= $model->telegram_enabled ? 'bg-success' : 'bg-secondary' ?>">
                            <i class="fas fa-<?= $model->telegram_enabled ? 'bell' : 'bell-slash' ?> me-1"></i>
                            <?= $model->telegram_enabled ? Yii::t('app', 'Active') : Yii::t('app', 'Disabled') ?>
                        </span>
                    <?php else: ?>
                        <?= Yii::t('app', 'Get notified on new drafts') ?>
                    <?php endif; ?>
                </div>
                <?= Html::a(Yii::t('app', 'Configure'), ['/telegram-settings/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>

        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-green"><i class="fas fa-file-excel"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Import Excel') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Import movements from an Excel file') ?></div>
                <?= Html::a(Yii::t('app', 'Import'), ['/imports/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>

        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-teal"><i class="fas fa-tags"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Categories') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Create and organize categories and subcategories') ?></div>
                <?= Html::a(Yii::t('app', 'Manage'), ['/categories/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>

        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-purple"><i class="fas fa-calendar-alt"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Installment Plans') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Recurring costs and installment plans') ?></div>
                <?= Html::a(Yii::t('app', 'Manage'), ['/installments/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>

        <?php if (Yii::$app->privilegeRole->isSysadmin()): ?>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-amber"><i class="fas fa-shield-alt"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Roles') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Manage system roles and permissions') ?></div>
                <?= Html::a(Yii::t('app', 'Manage'), ['/roles/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-purple"><i class="fas fa-cogs"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Settings') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'System configuration and parameters') ?></div>
                <?= Html::a(Yii::t('app', 'Configure'), ['/settings/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (Yii::$app->privilegeRole->isHouseholder()): ?>
        <?php
            $memberCount = \app\models\Users::find()
                ->where(['household_id' => Yii::$app->user->identity->household_id])
                ->count();
        ?>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-blue"><i class="fas fa-users"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Household Members') ?></div>
                <div class="profile-card-desc">
                    <?= Yii::t('app', '{count}/5 members', ['count' => $memberCount]) ?>
                </div>
                <?= Html::a(Yii::t('app', 'Manage'), ['/users/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!Yii::$app->privilegeRole->isSysadmin()): ?>
        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-rose"><i class="fas fa-user-slash"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Delete account') ?></div>
                <?php if ($model->hasPendingDeletion()): ?>
                    <div class="profile-card-desc text-danger small">
                        <?= Yii::t('app', 'Scheduled: {time}', [
                            'time' => Yii::$app->formatter->asDatetime($model->deletion_requested_at + 86400, 'dd/MM HH:mm'),
                        ]) ?>
                    </div>
                    <?= Html::beginForm(['/users/cancel-deletion'], 'post') ?>
                        <?= Html::submitButton(Yii::t('app', 'Cancel'), ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                    <?= Html::endForm() ?>
                <?php else: ?>
                    <div class="profile-card-desc"><?= Yii::t('app', 'Permanently delete your account') ?></div>
                    <?= Html::a(Yii::t('app', 'Delete'), ['/users/request-deletion'], ['class' => 'btn btn-sm btn-outline-danger']) ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-6 col-md-4">
            <div class="profile-card">
                <div class="profile-card-icon pci-rose"><i class="fas fa-sign-out-alt"></i></div>
                <div class="profile-card-title"><?= Yii::t('app', 'Logout') ?></div>
                <div class="profile-card-desc"><?= Yii::t('app', 'Sign out of your account') ?></div>
                <?= Html::a(Yii::t('app', 'Logout'), ['/site/logout'], [
                    'class' => 'btn btn-sm btn-outline-danger',
                    'data-method' => 'post',
                ]) ?>
            </div>
        </div>

    </div>


<?php else: ?>

    <!-- Admin viewing another user -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user-cog me-2"></i> <?= Yii::t('app', 'Manage user') ?></h3>
        </div>
        <div class="card-body">
            <?php
            $roles = Roles::find()
                ->byLevelUpperThen(\app\rbac\PrivilegeRole::USER, \app\rbac\PrivilegeRole::ADMINISTRATOR)
                ->all();
            $privilege_list = ArrayHelper::map($roles, 'id', 'description');
            ?>

            <?php if (
                Yii::$app->privilegeRole->isSysadmin()
                && (int)$model->id !== (int)Yii::$app->user->id
                && $model->privilege->level >= \app\rbac\PrivilegeRole::ADMINISTRATOR
            ): ?>
                <?php $form = ActiveForm::begin(['id' => 'users-form']); ?>
                <div class="row align-items-end mb-3">
                    <div class="col-md-4">
                        <?= $form->field($model, 'role_id')->dropDownList($privilege_list)->label(Yii::t('app', 'Role')) ?>
                    </div>
                    <div class="col-md-4">
                        <?= Html::submitButton('<i class="fas fa-save"></i> ' . Yii::t('app', 'Save'), ['class' => 'btn btn-primary']) ?>
                    </div>
                </div>
                <?php ActiveForm::end(); ?>
            <?php else: ?>
                <p><strong><?= Yii::t('app', 'Role') ?>:</strong> <?= Html::encode($model->privilege->description) ?></p>
            <?php endif; ?>

            <hr>

            <div class="d-flex flex-wrap gap-2">
                <?php if (
                    (int)$model->is_active !== Users::STATUS_ACCOUNT_ACTIVE
                    && (int)$model->id !== (int)Yii::$app->user->id
                    && Yii::$app->user->identity->privilege->level > $model->privilege->level
                ): ?>
                    <?= Html::a('<i class="fas fa-toggle-on"></i> ' . Yii::t('app', 'Enable'), ['enable', 'id' => $model->id], [
                        'class' => 'btn btn-success',
                        'data' => ['confirm' => Yii::t('app', 'Do you want to enable this user?'), 'method' => 'post'],
                    ]) ?>
                <?php endif; ?>

                <?php if (
                    (int)$model->is_active === Users::STATUS_ACCOUNT_ACTIVE
                    && (int)$model->id !== (int)Yii::$app->user->id
                    && Yii::$app->user->identity->privilege->level > $model->privilege->level
                ): ?>
                    <?= Html::a('<i class="fas fa-toggle-off"></i> ' . Yii::t('app', 'Disable'), ['disable', 'id' => $model->id], [
                        'class' => 'btn btn-warning',
                        'data' => ['confirm' => Yii::t('app', 'Do you want to disable this user?'), 'method' => 'post'],
                    ]) ?>
                <?php endif; ?>

                <?php if (
                    (int)$model->is_active !== Users::STATUS_ACCOUNT_ACTIVE
                    && (int)$model->id !== (int)Yii::$app->user->id
                    && Yii::$app->user->identity->privilege->level > $model->privilege->level
                ): ?>
                    <?= Html::a('<i class="fas fa-trash-alt"></i> ' . Yii::t('app', 'Delete'), ['delete', 'id' => $model->id], [
                        'class' => 'btn btn-danger',
                        'data' => ['confirm' => Yii::t('app', 'Are you sure you want to delete this user?'), 'method' => 'post'],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php endif; ?>