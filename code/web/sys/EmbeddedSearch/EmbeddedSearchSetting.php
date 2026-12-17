<?php /** @noinspection PhpMissingFieldTypeInspection */

require_once ROOT_DIR . '/sys/Captcha/CaptchaSetting.php';

/**
 * Settings for the search bar partner websites embed to send searches to Aspen. Libraries point at a row
 * through Library::embeddedSearchSettingId, a library without one does not verify embedded searches.
 */
class EmbeddedSearchSetting extends DataObject {
	public $__table = 'embedded_search_settings';
	public $__displayNameColumn = 'name';
	public $id;
	public $name;
	public $captchaSettingId;
	public $allowedHostnames;

	private $_libraries;

	static function getObjectStructure(string $context = ''): array {
		$libraryList = Library::getLibraryList(!UserAccount::userHasPermission('Administer All Libraries'));
		return [
			'id' => [
				'property' => 'id',
				'type' => 'label',
				'label' => 'Id',
				'description' => 'The unique id',
			],
			'name' => [
				'property' => 'name',
				'type' => 'text',
				'label' => 'Name',
				'description' => 'A name for these settings',
				'maxLength' => 50,
				'required' => true,
				'uniqueProperty' => true,
			],
			'captchaSettingId' => [
				'property' => 'captchaSettingId',
				'type' => 'enum',
				'values' => CaptchaSetting::getSettingNames(),
				'label' => 'Captcha Settings',
				'description' => 'The captcha used to verify that a person submitted the search',
				'required' => true,
				'note' => 'Captcha settings are created in Third Party Enrichment > Captcha Settings.',
			],
			'allowedHostnames' => [
				'property' => 'allowedHostnames',
				'type' => 'textarea',
				'label' => 'Allowed Partner Hostnames',
				'description' => 'Hostnames of the partner websites allowed to embed the search bar, one per line',
				'note' => 'One hostname per line, for example <code>www.library.example.org</code>. Use <code>*.example.org</code> to allow every subdomain. The same hostnames must also be allowed in the captcha provider.',
				'hideInLists' => true,
				'serverValidation' => 'validateAllowedHostnames',
			],
			'libraries' => [
				'property' => 'libraries',
				'type' => 'multiSelect',
				'listStyle' => 'checkboxSimple',
				'label' => 'Libraries',
				'description' => 'Define libraries that use these settings',
				'values' => $libraryList,
				'hideInLists' => true,
			],
		];
	}

	public function __get($name) {
		if ($name == 'libraries') {
			if (!isset($this->_libraries) && $this->id) {
				$this->_libraries = [];
				$library = new Library();
				$library->embeddedSearchSettingId = $this->id;
				$library->find();
				while ($library->fetch()) {
					$this->_libraries[$library->libraryId] = $library->libraryId;
				}
			}
			return $this->_libraries;
		}
		return parent::__get($name);
	}

	public function __set($name, $value) {
		if ($name == 'libraries') {
			$this->_libraries = $value;
		} else {
			parent::__set($name, $value);
		}
	}

	public function update(string $context = ''): int|bool {
		$ret = parent::update();
		if ($ret !== false) {
			$this->saveLibraries();
		}
		return $ret;
	}

	public function insert(string $context = ''): int|bool {
		$ret = parent::insert();
		if ($ret !== false) {
			$this->saveLibraries();
		}
		return $ret;
	}

	public function delete(bool $useWhere = false, bool $hardDelete = false): bool|int {
		$ret = parent::delete($useWhere, $hardDelete);
		if ($ret !== false) {
			$this->_libraries = [];
			$this->saveLibraries();
		}
		return $ret;
	}

	public function saveLibraries(): void {
		if (isset($this->_libraries) && is_array($this->_libraries)) {
			$libraryList = Library::getLibraryList(!UserAccount::userHasPermission('Administer All Libraries'));
			foreach ($libraryList as $libraryId => $displayName) {
				$library = new Library();
				$library->libraryId = $libraryId;
				$library->find(true);
				if (in_array($libraryId, $this->_libraries)) {
					if ($library->embeddedSearchSettingId != $this->id) {
						$library->embeddedSearchSettingId = $this->id;
						$library->update();
					}
				} elseif ($library->embeddedSearchSettingId == $this->id) {
					$library->embeddedSearchSettingId = -1;
					$library->update();
				}
			}
			unset($this->_libraries);
		}
	}

	static function getSettingsForLibrary(?Library $library): ?EmbeddedSearchSetting {
		if ($library == null || empty($library->embeddedSearchSettingId) || $library->embeddedSearchSettingId == -1) {
			return null;
		}
		$setting = new EmbeddedSearchSetting();
		$setting->id = $library->embeddedSearchSettingId;
		if ($setting->find(true)) {
			return $setting;
		}
		return null;
	}

	/**
	 * @return string[] Lower case hostnames or *.domain wildcards, without blank lines.
	 */
	public function getAllowedHostnameList(): array {
		$hostnames = [];
		foreach (preg_split('/\R/', (string)$this->allowedHostnames) as $line) {
			$hostname = strtolower(trim($line));
			if ($hostname !== '') {
				$hostnames[] = $hostname;
			}
		}
		return $hostnames;
	}

	public function isHostnameAllowed(?string $hostname): bool {
		if (empty($hostname)) {
			return false;
		}
		$hostname = strtolower($hostname);
		foreach ($this->getAllowedHostnameList() as $allowedHostname) {
			if (str_starts_with($allowedHostname, '*.')) {
				if (str_ends_with($hostname, substr($allowedHostname, 1))) {
					return true;
				}
			} elseif ($hostname === $allowedHostname) {
				return true;
			}
		}
		return false;
	}

	/** @noinspection PhpUnused */
	function validateAllowedHostnames(): array {
		$validationResults = [
			'validatedOk' => true,
			'errors' => [],
		];
		foreach ($this->getAllowedHostnameList() as $hostname) {
			if (!preg_match('/^(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)*[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', $hostname)) {
				$validationResults['validatedOk'] = false;
				$validationResults['errors'][] = translate([
					'text' => '%1% is not a valid hostname. Enter only the hostname, without http:// or a path.',
					1 => $hostname,
					'isAdminFacing' => true,
				]);
			}
		}
		return $validationResults;
	}

	public static function getCatalogUrl(Library $library): string {
		global $configArray;
		return !empty($library->baseUrl) ? $library->baseUrl : $configArray['Site']['url'];
	}
}
