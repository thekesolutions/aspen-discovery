<?php

require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchSetting.php';

/**
 * Decides whether an embedded search was submitted by a person from an allowed partner website.
 */
class EmbeddedSearchVerifier {
	const PASSED = 'passed';
	const MISSING_TOKEN = 'missing_token';
	const REJECTED = 'rejected';
	const HOSTNAME_NOT_ALLOWED = 'hostname_not_allowed';
	const PROVIDER_ERROR = 'provider_error';

	private EmbeddedSearchSetting $setting;
	private CaptchaProvider $provider;

	public function __construct(EmbeddedSearchSetting $setting, CaptchaProvider $provider) {
		$this->setting = $setting;
		$this->provider = $provider;
	}

	/**
	 * @return string[]
	 */
	public static function getOutcomeLabels(): array {
		return [
			self::PASSED => 'Passed',
			self::MISSING_TOKEN => 'Missing captcha',
			self::REJECTED => 'Captcha rejected',
			self::HOSTNAME_NOT_ALLOWED => 'Hostname not allowed',
			self::PROVIDER_ERROR => 'Provider unavailable',
		];
	}

	/**
	 * @param string $token Captcha response submitted with the search.
	 * @param string $remoteIp Visitor IP passed on to the provider.
	 * @param string|null $origin Origin request header, used for providers that do not report a hostname.
	 * @return array{outcome: string, hostname: string} hostname is safe to store: either reported by the
	 *  provider, which only issues tokens on the hostnames allowed for its keys, or an allowed Origin.
	 */
	public function verify(string $token, string $remoteIp, ?string $origin): array {
		$originHostname = $this->getOriginHostname($origin);
		$allowedOriginHostname = $this->setting->isHostnameAllowed($originHostname) ? $originHostname : '';
		if ($token === '') {
			return $this->verification(self::MISSING_TOKEN, $allowedOriginHostname);
		}

		$result = $this->provider->verify($token, $remoteIp);
		if ($result->providerError) {
			return $this->verification(self::PROVIDER_ERROR, $allowedOriginHostname);
		}
		$hostname = $result->hostname ?? $originHostname;
		$storableHostname = $result->hostname ?? $allowedOriginHostname;
		if (!$result->success) {
			return $this->verification(self::REJECTED, $storableHostname);
		}
		if (!$this->setting->isHostnameAllowed($hostname)) {
			return $this->verification(self::HOSTNAME_NOT_ALLOWED, $storableHostname);
		}
		return $this->verification(self::PASSED, $hostname);
	}

	private function getOriginHostname(?string $origin): ?string {
		if (empty($origin)) {
			return null;
		}
		$hostname = parse_url($origin, PHP_URL_HOST);
		return is_string($hostname) ? strtolower($hostname) : null;
	}

	private function verification(string $outcome, ?string $hostname): array {
		return [
			'outcome' => $outcome,
			'hostname' => $hostname ?? '',
		];
	}
}
