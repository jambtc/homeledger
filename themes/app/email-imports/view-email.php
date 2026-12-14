<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $email app\models\ImportedEmails */
/* @var $ref string */

$backUrl = ($ref ?? 'history') === 'index' ? ['index'] : ['history'];
$this->title = Yii::t('app', 'Email') . ': ' . $email->subject;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Email Import'), 'url' => ['index']];
if (($ref ?? 'history') === 'history') {
    $this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'History'), 'url' => ['history']];
}
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-envelope me-2"></i><?= Html::encode($email->subject) ?></h5>
    </div>
    <div class="card-body">
        <dl class="row small mb-3">
            <dt class="col-sm-2"><?= Yii::t('app', 'From') ?></dt>
            <dd class="col-sm-10"><?= Html::encode($email->from_name ? "{$email->from_name} <{$email->from_email}>" : $email->from_email) ?></dd>
            <dt class="col-sm-2"><?= Yii::t('app', 'Received') ?></dt>
            <dd class="col-sm-10"><?= Yii::$app->formatter->asDatetime($email->received_at) ?></dd>
            <dt class="col-sm-2"><?= Yii::t('app', 'Status') ?></dt>
            <dd class="col-sm-10"><span class="badge bg-secondary"><?= Html::encode($email->getStatusLabel()) ?></span></dd>
        </dl>

        <?= $this->render('_evidence', ['drafts' => $email->getDrafts()->andWhere(['household_id' => $email->household_id])->with('importedEmail')->all()]) ?>

        <?php if ($email->body_html): ?>
            <div class="border rounded p-2 bg-light" style="max-height: 500px; overflow-y: auto;">
                <iframe srcdoc="<?= Html::encode($email->body_html) ?>"
                        sandbox=""
                        style="width:100%;min-height:300px;border:none;"
                        title="<?= Yii::t('app', 'Email body') ?>">
                </iframe>
            </div>
        <?php elseif ($email->body_text): ?>
            <pre class="border rounded p-2 bg-light small" style="max-height: 400px; overflow-y: auto; white-space: pre-wrap;"><?= Html::encode($email->body_text) ?></pre>
        <?php else: ?>
            <p class="text-muted"><?= Yii::t('app', 'No body available.') ?></p>
        <?php endif; ?>

        <div class="mt-3 d-flex justify-content-between">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i>', $backUrl, ['class' => 'btn btn-outline-secondary', 'aria-label' => Yii::t('app', 'Back'), 'title' => Yii::t('app', 'Back')]) ?>
            <?= Html::a('<i class="fas fa-trash me-1"></i>', ['delete-email', 'id' => $email->id, 'ref' => $ref ?? 'history'], [
                'class' => 'btn btn-outline-danger',
                'aria-label' => Yii::t('app', 'Delete'),
                'title' => Yii::t('app', 'Delete'),
                'data-method' => 'post',
                'data-confirm' => Yii::t('app', 'Delete this email?'),
            ]) ?>
        </div>
    </div>
</div>
