<?php

require_once ROOT_DIR . '/sys/Captcha/AbstractSiteverifyProvider.php';

/**
 * Cloudflare Turnstile.
 * @see https://developers.cloudflare.com/turnstile/
 */
class TurnstileProvider extends AbstractSiteverifyProvider {
	public function getScriptUrl(): string {
		return 'https://challenges.cloudflare.com/turnstile/v0/api.js';
	}

	/**
	 * interaction-only keeps the widget hidden unless Turnstile needs the visitor to click, and
	 * refresh-expired renews the token when the visitor waits longer than its 5 minute lifetime.
	 */
	public function getWidgetHtml(): string {
		return '<div class="cf-turnstile" data-sitekey="' . htmlspecialchars($this->siteKey, ENT_QUOTES) . '" data-appearance="interaction-only" data-refresh-expired="auto"></div>';
	}

	public function getResponseFieldName(): string {
		return 'cf-turnstile-response';
	}

	protected function getSiteverifyUrl(): string {
		return 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	}
}
