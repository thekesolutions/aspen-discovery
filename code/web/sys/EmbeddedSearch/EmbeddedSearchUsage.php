<?php /** @noinspection PhpMissingFieldTypeInspection */

/**
 * Daily count of embedded searches per library, partner hostname, captcha provider and verification outcome.
 * Search terms are never stored.
 */
class EmbeddedSearchUsage extends DataObject {
	public $__table = 'embedded_search_usage';
	public $id;
	public $libraryId;
	public $year;
	public $month;
	public $day;
	public $hostname;
	public $provider;
	public $outcome;
	public $count;

	static function getObjectStructure(string $context = ''): array {
		$libraryList = Library::getLibraryList(false);
		require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchVerifier.php';
		return [
			'id' => [
				'property' => 'id',
				'type' => 'label',
				'label' => 'Id',
				'description' => 'The unique id',
				'hideInLists' => true,
			],
			'libraryId' => [
				'property' => 'libraryId',
				'type' => 'enum',
				'values' => $libraryList,
				'label' => 'Library',
				'description' => 'The library whose catalog received the searches',
				'readOnly' => true,
			],
			'year' => [
				'property' => 'year',
				'type' => 'integer',
				'label' => 'Year',
				'description' => 'Year of the searches',
				'readOnly' => true,
			],
			'month' => [
				'property' => 'month',
				'type' => 'integer',
				'label' => 'Month',
				'description' => 'Month of the searches',
				'readOnly' => true,
			],
			'day' => [
				'property' => 'day',
				'type' => 'integer',
				'label' => 'Day',
				'description' => 'Day of the searches',
				'readOnly' => true,
			],
			'hostname' => [
				'property' => 'hostname',
				'type' => 'text',
				'label' => 'Partner Hostname',
				'description' => 'Hostname reported by the captcha provider, or the allowed Origin of the request, empty when unknown',
				'readOnly' => true,
			],
			'provider' => [
				'property' => 'provider',
				'type' => 'enum',
				'values' => CaptchaProviderFactory::getAvailableProviders(),
				'label' => 'Provider',
				'description' => 'The captcha provider that verified the searches',
				'readOnly' => true,
			],
			'outcome' => [
				'property' => 'outcome',
				'type' => 'enum',
				'values' => EmbeddedSearchVerifier::getOutcomeLabels(),
				'label' => 'Outcome',
				'description' => 'Result of verifying the searches',
				'readOnly' => true,
			],
			'count' => [
				'property' => 'count',
				'type' => 'integer',
				'label' => 'Searches',
				'description' => 'Number of searches',
				'readOnly' => true,
			],
		];
	}

	/**
	 * Adds one search to today's count. A single upsert on the unique key keeps concurrent requests from
	 * losing counts or creating duplicate rows.
	 */
	public static function record(int $libraryId, string $hostname, string $provider, string $outcome): void {
		$usage = new EmbeddedSearchUsage();
		$escapedHostname = $usage->escape(substr($hostname, 0, 255));
		$escapedProvider = $usage->escape($provider);
		$escapedOutcome = $usage->escape($outcome);
		$year = (int)date('Y');
		$month = (int)date('n');
		$day = (int)date('j');
		try {
			$usage->query("INSERT INTO embedded_search_usage (libraryId, year, month, day, hostname, provider, outcome, count) VALUES ($libraryId, $year, $month, $day, $escapedHostname, $escapedProvider, $escapedOutcome, 1) ON DUPLICATE KEY UPDATE count = count + 1");
		} catch (Exception $e) {
			global $logger;
			$logger->log('Could not record embedded search usage: ' . $e->getMessage(), Logger::LOG_ERROR);
		}
	}
}
