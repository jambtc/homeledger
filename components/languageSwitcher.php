<?php
namespace app\components;

use Yii;
use yii\helpers\Html;
use yii\web\Cookie;

class languageSwitcher extends \yii\base\Widget
{
	/* list of languages */
	public $languages = [
		'en-US' => 'English',
		'it-IT' => 'Italian',
		'es-ES' => 'Spanish',
		'fr-FR' => 'French',
	];

	public function init()
	{
		parent::init(); // Chiamata al metodo padre

		if (php_sapi_name() === 'cli') {
			return true;
		}

		// Controlla se è stata inviata una nuova lingua
		$languageNew = Yii::$app->request->get('language');
		if ($languageNew) {
			Yii::$app->language = $languageNew;

			// Salva la lingua nei cookie
			Yii::$app->response->cookies->add(new Cookie([
				'name' => Yii::$app->params['languageCookieName'],
				'value' => $languageNew,
				'httpOnly' => true,
				'expire' => time() + (86400 * 365), // 1 anno
			]));
		}
		// Se non è stata passata una lingua, leggi il valore dai cookie
		elseif (Yii::$app->request->cookies->has(Yii::$app->params['languageCookieName'])) {
			Yii::$app->language = Yii::$app->request->cookies->getValue(Yii::$app->params['languageCookieName'], 'it-IT'); // Default: Italiano
		}
	}

	public function run()
	{
		$currentLanguage = Yii::$app->language;

		// Creiamo il dropdown con Html::dropDownList
		echo Html::dropDownList(
			'language-switcher',
			$currentLanguage,
			$this->languages,
			[
				'class' => 'form-select language-switcher',
				'id' => 'language-switcher'
			]
		);

		// Script per intercettare il cambio di lingua e chiamare il controller via AJAX
		$js = <<<JS
			$(document).ready(function(){
				$('#language-switcher').change(function(){
					var selectedLang = $(this).val();
					
					$.ajax({
						url: '/site/change-language',
						type: 'POST',
						data: { language: selectedLang },
						headers: {
							'X-CSRF-Token': yii.getCsrfToken()  // Aggiunta del token CSRF
						},
						success: function(response) {
							location.reload(); // Ricarica la pagina per applicare la lingua
						}
					});
				});
			});
		JS;


		$this->view->registerJs($js);
	}
}
