<?php

require_once ROOT_DIR . '/Action.php';
require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchVerifier.php';
require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchUsage.php';

/**
 * Entry point for the search bar partner websites embed. It never runs a search itself: it verifies the
 * captcha, records the outcome and redirects to the regular results page, so a failed verification still
 * gives the patron results, under the protection every other search gets.
 */
class Search_Embedded extends Action {
	const MAX_LOOKFOR_LENGTH = 1000;

	function launch(): void {
		$library = Library::getActiveLibrary();
		$setting = EmbeddedSearchSetting::getSettingsForLibrary($library);
		$captchaSetting = $setting == null ? null : CaptchaSetting::getSettingsById($setting->captchaSettingId);
		$provider = $captchaSetting?->getProvider();
		$resultsUrl = $this->getResultsUrl();
		if ($provider != null) {
			$verifier = new EmbeddedSearchVerifier($setting, $provider);
			$token = $_POST[$provider->getResponseFieldName()] ?? '';
			$verification = $verifier->verify(is_string($token) ? $token : '', (string)IPAddress::getClientIP(), $_SERVER['HTTP_ORIGIN'] ?? null);
			EmbeddedSearchUsage::record($library->libraryId, $verification['hostname'], $captchaSetting->provider, $verification['outcome']);
			$signer = $setting->getLinkSigner();
			if ($signer != null && $verification['outcome'] == EmbeddedSearchVerifier::PASSED) {
				$resultsUrl = $signer->sign($resultsUrl, time());
			}
		}

		header('Location: ' . $resultsUrl, true, 303);
		die();
	}

	/**
	 * The search bar searches the library catalog with its default index. RFC 3986 encoding leaves the URL as
	 * Cloudflare normalizes it, so a signature over it stays valid.
	 */
	private function getResultsUrl(): string {
		$lookfor = $_REQUEST['lookfor'] ?? '';
		return '/Union/Search?' . http_build_query([
			'lookfor' => is_string($lookfor) ? mb_substr(trim($lookfor), 0, self::MAX_LOOKFOR_LENGTH) : '',
			'searchSource' => 'local',
		], '', '&', PHP_QUERY_RFC3986);
	}

	function getBreadcrumbs(): array {
		return [];
	}
}
