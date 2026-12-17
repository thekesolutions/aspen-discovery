<?php

require_once ROOT_DIR . '/sys/Captcha/CaptchaResult.php';

/**
 * A captcha service that renders a widget in a page and verifies the token it produces on the server.
 * Each implementation is built for one CaptchaSetting, so it already knows its keys.
 */
interface CaptchaProvider {
	/** URL of the provider script that renders the widget. */
	public function getScriptUrl(): string;

	/** Markup for the widget, placed inside the form. */
	public function getWidgetHtml(): string;

	/** Name of the form field in which the widget submits its token. */
	public function getResponseFieldName(): string;

	public function verify(string $token, string $remoteIp): CaptchaResult;
}
