<?php

declare(strict_types=1);

use yii\helpers\Html;

$privacyParams = Yii::$app->params['privacy'] ?? [];
$company = $privacyParams['company'] ?? [];

$companyName = (string)($company['name'] ?? '');
$companyAddress = (string)($company['address'] ?? '');
$companyCf = (string)($company['cf'] ?? '');
$companytax_code = (string)($company['tax_code'] ?? '');
$registeredMailAddress = (string)($company['registeredMailAddress'] ?? '');

$portalUrl = (string)($privacyParams['portalUrl'] ?? '');
$lastUpdate = (string)($privacyParams['lastUpdate'] ?? '');

$sections = $privacyParams['sections'];;

$this->title = Yii::t('app', 'INFORMATIVA PER {appname} AI SENSI DELL`Art. 13 GDPR REG UE 679/2016', [
	'appname' => strtoupper((string)Yii::$app->name),
]);

?>
<div class="container py-5 mt-4">
	<div class="row justify-content-center">
		<div class="col-lg-10">
			<div class="bg-white p-4 p-md-5 shadow rounded-3">
				<h1 class="mb-4 text-center"><?= Html::encode($this->title) ?></h1>

				<p class="lead">
					<?= Yii::t('app', 'privacy.intro', [
						'company'    => $companyName,
						'address'    => $companyAddress,
						'cf'         => $companyCf,
						'tax_code'       => $companytax_code,
						'regulation' => 'UE 2016/679 (GDPR)',
					]) ?>
				</p>

				<h4 class="text-primary">
					<?= Yii::t('app', '1. Controller, Data Protection Officer and Authorized Persons') ?>
				</h4>

				<p>
					<?= Yii::t('app', 'The data controller is {company}.', ['company' => $companyName]) ?>
				</p>

				<p>
					<?= Yii::t('app', 'The Data Controller has appointed a Data Protection Officer (hereinafter DPO) who can be contacted at the following email address: {email}', [
						'email' => (string)Yii::$app->params['dpoEmail'],
					]) ?>
				</p>

				<p>
					<?= Yii::t('app', 'The updated list of data processors and authorized persons is kept at the registered office of the Data Controller.') ?>
				</p>

				<h4 class="text-primary">
					<?= Yii::t('app', '2. Object of processing') ?>
				</h4>

				<p>
					<?= Yii::t('app', 'The Data Controller processes the following personal data provided by you on the portal {portalUrl} during registration:', [
						'portalUrl' => $portalUrl,
					]) ?>
				</p>

				<ul>
					<li><?= Yii::t('app', 'If you are a visitor: name, surname, date of birth, nationality, type of document (e.g. driver’s license or ID card), document number, document expiry date, uploaded document, phone number, email address, vehicle license plate.') ?></li>
					<li><?= Yii::t('app', 'If you are an employee of a company located in the consortium area: name, surname, date of birth, nationality, type of document, document number, document expiry date, phone number, company name, uploaded identification document, email.') ?></li>
				</ul>

				<?php foreach ($sections as $i): ?>
					<div class="mb-4">
						<h4 class="text-primary"><?= Yii::t('app', "privacy.section{$i}.title") ?></h4>
						<p><?= Yii::t('app', "privacy.section{$i}.content") ?></p>
					</div>
				<?php endforeach; ?>

				<h4 class="text-primary">
					<?= Yii::t('app', '11. How to Exercise Your Rights') ?>
				</h4>

				<p><?= Yii::t('app', 'You may exercise your rights at any time by sending:') ?></p>

				<ul>
					<li>
						<?= Yii::t('app', 'a registered letter with return receipt to {company} – {address};', [
							'company' => $companyName,
							'address' => $registeredMailAddress !== '' ? $registeredMailAddress : $companyAddress,
						]) ?>
					</li>
					<li><?= Yii::t('app', 'an email to the certified address {pecEmail}', ['pecEmail' => (string)Yii::$app->params['pecEmail']]) ?></li>
					<li><?= Yii::t('app', 'an email to the address {infoEmail}', ['infoEmail' => (string)Yii::$app->params['supportEmail']]) ?></li>
					<li><?= Yii::t('app', 'an email to the address {dpoEmail}', ['dpoEmail' => (string)Yii::$app->params['dpoEmail']]) ?></li>
				</ul>


				<hr class="my-4">

				<p class="small text-muted text-center">
					<?= Yii::t('app', 'Last update: {date}', ['date' => $lastUpdate]) ?>
				</p>
			</div>
		</div>
	</div>
</div>