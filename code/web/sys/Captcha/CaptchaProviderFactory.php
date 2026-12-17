<?php

require_once ROOT_DIR . '/sys/Captcha/TurnstileProvider.php';

class CaptchaProviderFactory {
	const TURNSTILE = 'turnstile';

	/**
	 * Providers an administrator can choose, keyed by the value stored in captcha_settings.provider.
	 * @return string[]
	 */
	public static function getAvailableProviders(): array {
		return [
			self::TURNSTILE => 'Cloudflare Turnstile',
		];
	}

	public static function create(CaptchaSetting $setting): ?CaptchaProvider {
		return match ($setting->provider) {
			self::TURNSTILE => new TurnstileProvider((string)$setting->siteKey, (string)$setting->secretKey),
			default => null,
		};
	}
}
