<?php

use app\models\ImportedEmails;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $emails ImportedEmails[] */

$this->title = Yii::t('app', 'Email history');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Email Import'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$badgeColors = [
    ImportedEmails::STATUS_NEW        => 'primary',
    ImportedEmails::STATUS_PROCESSING => 'info',
    ImportedEmails::STATUS_PARSED     => 'success',
    ImportedEmails::STATUS_IGNORED    => 'secondary',
    ImportedEmails::STATUS_ERROR      => 'danger',
    ImportedEmails::STATUS_DUPLICATE  => 'warning',
];
?>

<div class="container-fluid history-index">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-nowrap gap-2">
        <h4 class="mb-0 text-nowrap text-truncate"><i class="fas fa-history me-2"></i><?= Html::encode($this->title) ?></h4>
        <?= Html::a('<i class="fas fa-inbox"></i><span class="d-none d-md-inline"> ' . Yii::t('app', 'Drafts queue') . '</span>', ['index'], [
            'class' => 'btn btn-outline-primary btn-sm flex-shrink-0',
            'aria-label' => Yii::t('app', 'Drafts queue'),
            'title' => Yii::t('app', 'Drafts queue'),
        ]) ?>
    </div>

    <?php if (empty($emails)): ?>
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-history fa-3x mb-3"></i>
                <p><?= Yii::t('app', 'No emails received yet.') ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= Yii::t('app', 'Received') ?></th>
                            <th><?= Yii::t('app', 'From') ?></th>
                            <th><?= Yii::t('app', 'Subject') ?></th>
                            <th><?= Yii::t('app', 'Status') ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emails as $email): ?>
                            <tr>
                                <td class="text-muted small text-nowrap"><?= Yii::$app->formatter->asDatetime($email->received_at) ?></td>
                                <td class="small"><?= Html::encode($email->from_name ?: $email->from_email) ?></td>
                                <td class="small"><?= Html::encode($email->subject) ?></td>
                                <td>
                                    <span class="badge bg-<?= $badgeColors[$email->status] ?? 'secondary' ?>">
                                        <?= Html::encode($email->getStatusLabel()) ?>
                                    </span>
                                    <?php if ($email->error_message): ?>
                                        <i class="fas fa-exclamation-circle text-danger ms-1"
                                            title="<?= Html::encode($email->error_message) ?>"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <?= Html::a('<i class="fas fa-eye"></i>', ['view-email', 'id' => $email->id, 'ref' => 'history'], ['class' => 'btn btn-sm btn-outline-secondary', 'aria-label' => Yii::t('app', 'View email'), 'title' => Yii::t('app', 'View email')]) ?>
                                    <?= Html::a('<i class="fas fa-trash"></i>', ['delete-email', 'id' => $email->id], [
                                        'class' => 'btn btn-sm btn-outline-danger ms-1',
                                        'aria-label' => Yii::t('app', 'Delete'),
                                        'title' => Yii::t('app', 'Delete'),
                                        'data-method' => 'post',
                                        'data-confirm' => Yii::t('app', 'Delete this email?'),
                                    ]) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>