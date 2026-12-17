<?php

require_once ROOT_DIR . '/sys/Captcha/CaptchaProvider.php';
require_once ROOT_DIR . '/sys/CurlWrapper.php';

/**
 * Base for providers verified by posting (secret, response, remoteip) to a siteverify endpoint that answers
 * with JSON containing success, hostname and error-codes. Turnstile, reCAPTCHA and hCaptcha share this shape.
 */
abstract class AbstractSiteverifyProvider implements CaptchaProvider {
	/** Longest token accepted, Turnstile documents 2048 characters. */
	const MAX_TOKEN_LENGTH = 2048;
	const TIMEOUT_SECONDS = 5;

	protected string $siteKey;
	protected string $secretKey;

	public function __construct(string $siteKey, string $secretKey) {
		$this->siteKey = $siteKey;
		$this->secretKey = $secretKey;
	}

	abstract protected function getSiteverifyUrl(): string;

	public function verify(string $token, string $remoteIp): CaptchaResult {
		if ($token === '') {
			return CaptchaResult::rejected(['missing-input-response']);
		}
		if (strlen($token) > self::MAX_TOKEN_LENGTH) {
			return CaptchaResult::rejected(['invalid-input-response']);
		}

		$postParams = [
			'secret' => $this->secretKey,
			'response' => $token,
		];
		if ($remoteIp !== '') {
			$postParams['remoteip'] = $remoteIp;
		}

		$curl = $this->createCurlWrapper();
		$curl->setTimeout(self::TIMEOUT_SECONDS);
		$response = $curl->curlPostPage($this->getSiteverifyUrl(), $postParams);
		$responseCode = $curl->getResponseCode();
		$curl->close_curl();

		global $logger;
		if ($response === false || $responseCode != 200) {
			$logger->log(get_class($this) . " siteverify failed with response code $responseCode", Logger::LOG_ERROR);
			return CaptchaResult::providerUnavailable('provider-unreachable');
		}
		$answer = json_decode($response, true);
		if (!is_array($answer) || !array_key_exists('success', $answer)) {
			$logger->log(get_class($this) . ' siteverify returned an unexpected response', Logger::LOG_ERROR);
			return CaptchaResult::providerUnavailable('provider-invalid-response');
		}

		$hostname = isset($answer['hostname']) && is_string($answer['hostname']) ? $answer['hostname'] : null;
		if ($answer['success'] === true) {
			$score = isset($answer['score']) && is_numeric($answer['score']) ? (float)$answer['score'] : null;
			return CaptchaResult::passed($hostname, $score);
		}
		$errorCodes = isset($answer['error-codes']) && is_array($answer['error-codes']) ? $answer['error-codes'] : [];
		return CaptchaResult::rejected($errorCodes, $hostname);
	}

	protected function createCurlWrapper(): CurlWrapper {
		return new CurlWrapper();
	}
}
