<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */

$this->title = Yii::t('app', 'How HomeLedger works');
$this->params['indexable'] = true;
$this->params['meta_description'] = Yii::t('app', 'HomeLedger is the household budget app for families: shared income and expenses, categories, reports and bank statement imports.');
$this->registerLinkTag(['rel' => 'canonical', 'href' => Url::home(true)]);
?>
<div class="how-it-works">

    <!-- Hero -->
    <div class="hiw-hero">
        <div class="auth-brand-logo mb-3">
            <img src="/bundles/site/images/logo-homeledger.svg" alt="HomeLedger">
        </div>
        <h1 class="hiw-hero-title">Home<span>Ledger</span></h1>
        <p class="hiw-hero-sub">
            <?= Yii::t('app', 'The household budget app designed for daily family life.') ?>
        </p>
        <div class="hiw-hero-cta">
            <?= Html::a(Yii::t('app', 'Create free account'), Url::to(['site/register']), ['class' => 'btn btn-primary btn-lg hiw-btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Sign in'), Url::to(['site/login']), ['class' => 'btn btn-outline-secondary btn-lg hiw-btn-outline']) ?>
        </div>
    </div>

    <!-- Feature sections -->
    <div class="hiw-sections">

        <div class="hiw-section">
            <div class="hiw-section-icon">👨‍👩‍👧‍👦</div>
            <div class="hiw-section-body">
                <h2><?= Yii::t('app', 'One household, up to 5 members') ?></h2>
                <p><?= Yii::t('app', 'When you register, HomeLedger creates your personal household. You become the administrator and can invite up to 4 more family members. Everyone sees the shared budget and can add income or expenses from their own device.') ?></p>
                <ul>
                    <li><?= Yii::t('app', 'Each member can see who inserted each transaction') ?></li>
                    <li><?= Yii::t('app', 'Filter between "my entries" and "all household entries"') ?></li>
                    <li><?= Yii::t('app', 'The administrator manages roles and can remove members') ?></li>
                </ul>
            </div>
        </div>

        <div class="hiw-section hiw-section-alt">
            <div class="hiw-section-icon">📊</div>
            <div class="hiw-section-body">
                <h2><?= Yii::t('app', 'Income, expenses and annual reports') ?></h2>
                <p><?= Yii::t('app', 'Every transaction is assigned to a category (house, car, children, utilities…) and a subcategory. HomeLedger automatically builds annual summaries and trend charts so you always know where the money is going.') ?></p>
                <ul>
                    <li><?= Yii::t('app', 'Monthly bar chart: income vs expenses') ?></li>
                    <li><?= Yii::t('app', 'Expense breakdown by macro-area') ?></li>
                    <li><?= Yii::t('app', 'Year-by-year comparison on the range report') ?></li>
                </ul>
            </div>
        </div>

        <div class="hiw-section">
            <div class="hiw-section-icon">📧</div>
            <div class="hiw-section-body">
                <h2><?= Yii::t('app', 'Automatic email import') ?></h2>
                <p><?= Yii::t('app', 'Connect a Gmail or IMAP mailbox. HomeLedger reads your inbox every 5 minutes, extracts amounts and dates from bank notifications, PayPal receipts and utility emails, and creates draft transactions for your review.') ?></p>
                <ul>
                    <li><?= Yii::t('app', 'Works with Gmail, IMAP-enabled providers') ?></li>
                    <li><?= Yii::t('app', 'Drafts wait for your approval before becoming real transactions') ?></li>
                    <li><?= Yii::t('app', 'Edit amount, category and date before confirming') ?></li>
                </ul>
            </div>
        </div>

        <div class="hiw-section hiw-section-alt">
            <div class="hiw-section-icon">🤖</div>
            <div class="hiw-section-body">
                <h2><?= Yii::t('app', 'AI that categorises for you') ?></h2>
                <p><?= Yii::t('app', 'When HomeLedger imports an email, an AI model analyses the transaction — amount, merchant, subject — and suggests the most likely macro-area and subcategory from your personal budget. No training required: it works with the categories you already have.') ?></p>
                <ul>
                    <li><?= Yii::t('app', 'Automatic suggestion on every email-imported draft') ?></li>
                    <li><?= Yii::t('app', 'You always review before confirming — AI assists, you decide') ?></li>
                    <li><?= Yii::t('app', 'The more categories you define, the more accurate the suggestions') ?></li>
                </ul>
            </div>
        </div>

        <div class="hiw-section">
            <div class="hiw-section-icon">📱</div>
            <div class="hiw-section-body">
                <h2><?= Yii::t('app', 'Mobile-first PWA') ?></h2>
                <p><?= Yii::t('app', 'HomeLedger is a Progressive Web App. Install it on your home screen like a native app — no app store needed. It works on Android, iPhone, iPad and desktop with the same interface optimised for small screens.') ?></p>
                <ul>
                    <li><?= Yii::t('app', 'Add to home screen from browser menu') ?></li>
                    <li><?= Yii::t('app', 'Fast entry: date, type, amount, category in 5 seconds') ?></li>
                    <li><?= Yii::t('app', 'Works offline for viewing recent data') ?></li>
                </ul>
            </div>
        </div>

        <div class="hiw-section">
            <div class="hiw-section-icon">📂</div>
            <div class="hiw-section-body">
                <h2><?= Yii::t('app', 'Import from Excel and recurring costs') ?></h2>
                <p><?= Yii::t('app', 'Already have your expenses in a spreadsheet? Upload an Excel file and map the columns to import all your history in one shot. Set up instalment plans for mortgages, subscriptions and recurring bills — HomeLedger generates the transactions automatically each month.') ?></p>
                <ul>
                    <li><?= Yii::t('app', 'Excel column mapping with live preview') ?></li>
                    <li><?= Yii::t('app', 'Installment plans auto-generate monthly transactions') ?></li>
                    <li><?= Yii::t('app', 'Telegram notifications on new email drafts') ?></li>
                </ul>
            </div>
        </div>

    </div>

    <!-- Bottom CTA -->
    <div class="hiw-bottom-cta">
        <h2><?= Yii::t('app', 'Ready to take control of your household budget?') ?></h2>
        <p><?= Yii::t('app', 'Free, no credit card, no subscription. Your data stays on your server.') ?></p>
        <div class="hiw-hero-cta">
            <?= Html::a(Yii::t('app', 'Create free account'), Url::to(['site/register']), ['class' => 'btn btn-primary btn-lg hiw-btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Back to login'), Url::to(['site/login']), ['class' => 'btn btn-outline-secondary btn-lg hiw-btn-outline']) ?>
        </div>
        <p class="small mt-3 mb-0"><?= Html::a(Yii::t('app', 'Privacy policy'), ['/site/policy']) ?></p>
    </div>

</div>
