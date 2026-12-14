<?php

use app\models\ImportedTransactions;
use yii\helpers\Html;

/** @var app\models\ImportedTransactions[] $drafts */
?>
<div class="list-group mb-3 email-evidence">
    <?php foreach ($drafts as $evidence): ?>
        <div class="list-group-item">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="text-break">
                    <span class="badge bg-<?= $evidence->status === ImportedTransactions::STATUS_LINKED ? 'primary' : 'secondary' ?>"><?= Html::encode($evidence->getStatusLabel()) ?></span>
                    <?php if ($evidence->transaction_date): ?><span class="small ms-1"><?= Yii::$app->formatter->asDate($evidence->transaction_date) ?></span><?php endif; ?>
                    <?php if ($evidence->importedEmail): ?>
                        <div><?= Html::a(Html::encode($evidence->importedEmail->subject), ['/email-imports/view-email', 'id' => $evidence->imported_email_id]) ?></div>
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($evidence->transaction_id): ?>
                        <?= Html::a('<i class="fas fa-receipt me-1"></i>' . Yii::t('app', 'Movement') . ' #' . (int)$evidence->transaction_id, ['/transactions/update', 'id' => $evidence->transaction_id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php endif; ?>
                    <?php if ($evidence->status === ImportedTransactions::STATUS_LINKED): ?>
                        <?= Html::beginForm(['/email-imports/unlink'], 'post', ['class' => 'reconciliation-unlink-form']) ?>
                            <?= Html::hiddenInput('id', $evidence->id) ?>
                            <?= Html::submitButton('<i class="fas fa-unlink me-1"></i>' . Yii::t('app', 'Unlink'), ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                        <?= Html::endForm() ?>
                    <?php elseif (in_array($evidence->status, [ImportedTransactions::STATUS_TO_REVIEW, ImportedTransactions::STATUS_DUPLICATE], true)): ?>
                        <?= Html::a('<i class="fas fa-link me-1"></i>' . Yii::t('app', 'Associate'), ['/email-imports/associate', 'id' => $evidence->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
