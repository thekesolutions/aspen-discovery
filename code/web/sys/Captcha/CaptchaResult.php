<?php

/**
 * Outcome of verifying a captcha token with its provider.
 */
class CaptchaResult {
	/** The provider confirmed the token. */
	public bool $success;
	/** The provider could not be reached or answered with something unexpected. */
	public bool $providerError;
	/** Hostname where the challenge was solved, when the provider reports it. */
	public ?string $hostname;
	/** Score between 0 and 1 for providers that return one, null otherwise. */
	public ?float $score;
	/** @var string[] Error codes reported by the provider or set locally. */
	public array $errorCodes;

	private function __construct(bool $success, bool $providerError, ?string $hostname, ?float $score, array $errorCodes) {
		$this->success = $success;
		$this->providerError = $providerError;
		$this->hostname = $hostname;
		$this->score = $score;
		$this->errorCodes = $errorCodes;
	}

	public static function passed(?string $hostname, ?float $score = null): CaptchaResult {
		return new CaptchaResult(true, false, $hostname, $score, []);
	}

	public static function rejected(array $errorCodes, ?string $hostname = null): CaptchaResult {
		return new CaptchaResult(false, false, $hostname, null, $errorCodes);
	}

	public static function providerUnavailable(string $errorCode): CaptchaResult {
		return new CaptchaResult(false, true, null, null, [$errorCode]);
	}
}
