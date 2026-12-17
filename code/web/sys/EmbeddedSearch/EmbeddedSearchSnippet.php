<?php

require_once ROOT_DIR . '/sys/Captcha/CaptchaProvider.php';

/**
 * HTML partners paste into their website to send searches to Aspen's /Search/Embedded endpoint.
 * The search bar searches the library catalog by keyword.
 */
class EmbeddedSearchSnippet {
	private CaptchaProvider $provider;
	private string $catalogUrl;

	public function __construct(CaptchaProvider $provider, string $catalogUrl) {
		$this->provider = $provider;
		$this->catalogUrl = $catalogUrl;
	}

	public function build(): string {
		$actionUrl = rtrim($this->catalogUrl, '/') . '/Search/Embedded';
		$lines = self::getDefaultStyleLines();
		$lines[] = '<form class="aspen-search" role="search" method="post" action="' . self::escape($actionUrl) . '">';
		$lines[] = "\t" . '<label class="aspen-search__label" for="aspen-search-lookfor">' . self::escape(translate(['text' => 'Search the catalog', 'isPublicFacing' => true])) . '</label>';
		$lines[] = "\t" . '<input class="aspen-search__input" id="aspen-search-lookfor" name="lookfor" type="search" required>';
		$lines[] = "\t" . $this->provider->getWidgetHtml();
		$lines[] = "\t" . '<button class="aspen-search__button" type="submit">' . self::escape(translate(['text' => 'Search', 'isPublicFacing' => true])) . '</button>';
		$lines[] = '</form>';
		$lines[] = '<script src="' . self::escape($this->provider->getScriptUrl()) . '" async defer></script>';
		return implode("\n", $lines);
	}

	/**
	 * Minimal styles that meet WCAG 2.1 AA: text contrast above 4.5:1, a visible focus outline and
	 * 44px high controls. Partners restyle further with their own CSS on the aspen-search classes.
	 * @return string[]
	 */
	private static function getDefaultStyleLines(): array {
		$lines = [];
		$lines[] = '<style>';
		$lines[] = "\t" . '.aspen-search { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }';
		$lines[] = "\t" . '.aspen-search__label { width: 100%; font-weight: 600; color: #1a1a1a; }';
		$lines[] = "\t" . '.aspen-search__input { flex: 1 1 15rem; min-height: 2.75rem; padding: 0.5rem 0.75rem; border: 1px solid #595959; border-radius: 4px; color: #1a1a1a; background: #ffffff; font: inherit; }';
		$lines[] = "\t" . '.aspen-search__button { min-height: 2.75rem; padding: 0.5rem 1.25rem; border: 1px solid #0b4f8a; border-radius: 4px; color: #ffffff; background: #0b4f8a; font: inherit; cursor: pointer; }';
		$lines[] = "\t" . '.aspen-search__button:hover { background: #083a66; }';
		$lines[] = "\t" . '.aspen-search__input:focus-visible, .aspen-search__button:focus-visible { outline: 3px solid #0b4f8a; outline-offset: 2px; }';
		$lines[] = '</style>';
		return $lines;
	}

	private static function escape(string $value): string {
		return htmlspecialchars($value, ENT_QUOTES);
	}
}
