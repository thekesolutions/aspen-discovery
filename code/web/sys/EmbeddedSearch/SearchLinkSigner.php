<?php

/**
 * Signs a results URL with a timed HMAC that Cloudflare checks with is_timed_hmac_valid_v0, so a WAF rule can let
 * searches verified by Aspen through without a challenge. The MAC is HMAC-SHA256 over the URL before the
 * separator followed by the timestamp, in URL-safe Base64 without padding (the rule's "s" flag).
 * @see https://developers.cloudflare.com/waf/custom-rules/use-cases/configure-token-authentication/
 */
class SearchLinkSigner {
	const PARAMETER = 'verify';

	private string $secret;

	public function __construct(string $secret) {
		$this->secret = $secret;
	}

	/**
	 * @param string $url Path and query, with every value encoded as RFC 3986, since Cloudflare normalizes the
	 *  URL before the rule runs and a differently encoded URL would no longer match its signature.
	 * @return string The URL with the signature appended as the last parameter.
	 */
	public function sign(string $url, int $timestamp): string {
		$mac = rtrim(strtr(base64_encode(hash_hmac('sha256', $url . $timestamp, $this->secret, true)), '+/', '-_'), '=');
		return $url . self::getSeparator($url) . $timestamp . '-' . $mac;
	}

	private static function getSeparator(string $url): string {
		return (str_contains($url, '?') ? '&' : '?') . self::PARAMETER . '=';
	}
}
