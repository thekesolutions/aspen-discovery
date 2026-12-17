<?php /** @noinspection PhpMissingFieldTypeInspection */

require_once ROOT_DIR . '/sys/Captcha/CaptchaProviderFactory.php';

/**
 * Credentials for one captcha provider. A row holds no information about where it is used: features choose
 * a row by id (for example EmbeddedSearchSetting::captchaSettingId), so one row can serve several features
 * and libraries can use different rows of the same provider.
 */
class CaptchaSetting extends DataObject {
	public $__table = 'captcha_settings';
	public $__displayNameColumn = 'name';
	public $id;
	public $name;
	public $provider;
	public $siteKey;
	public $secretKey;

	function getEncryptedFieldNames(): array {
		return ['secretKey'];
	}

	static function getObjectStructure(string $context = ''): array {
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
				'description' => 'A name to identify these settings when choosing them elsewhere in Aspen',
				'maxLength' => 50,
				'required' => true,
				'uniqueProperty' => true,
			],
			'provider' => [
				'property' => 'provider',
				'type' => 'enum',
				'values' => CaptchaProviderFactory::getAvailableProviders(),
				'label' => 'Provider',
				'description' => 'The captcha service these keys belong to',
				'default' => CaptchaProviderFactory::TURNSTILE,
				'required' => true,
				'note' => 'Cannot be changed after saving because the keys belong to one provider. Create new settings to switch provider.',
				'serverValidation' => 'validateProviderUnchanged',
			],
			'siteKey' => [
				'property' => 'siteKey',
				'type' => 'text',
				'label' => 'Site Key',
				'description' => 'The public key placed in the page that shows the captcha',
				'maxLength' => 255,
				'required' => true,
			],
			'secretKey' => [
				'property' => 'secretKey',
				'type' => 'storedPassword',
				'label' => 'Secret Key',
				'description' => 'The private key Aspen uses to verify captcha responses',
				'maxLength' => 255,
				'required' => true,
				'hideInLists' => true,
			],
			'usedBy' => [
				'property' => 'usedBy',
				'type' => 'label',
				'label' => 'Used By',
				'description' => 'Aspen features that use these settings',
				'storeDb' => false,
				'hideInLists' => true,
				'note' => 'Used by the embedded search bar. Captcha for forms is still configured in reCAPTCHA Settings.',
			],
		];
	}

	public function __get($name) {
		if ($name == 'usedBy') {
			return $this->getUsageDescriptions();
		}
		return parent::__get($name);
	}

	/**
	 * @return string[]
	 */
	public function getUsageDescriptions(): array {
		$usage = [];
		if (empty($this->id)) {
			return $usage;
		}
		require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchSetting.php';
		$embeddedSearchSetting = new EmbeddedSearchSetting();
		$embeddedSearchSetting->captchaSettingId = $this->id;
		$embeddedSearchSetting->find();
		while ($embeddedSearchSetting->fetch()) {
			$usage[] = translate([
				'text' => 'Embedded Search Settings: %1%',
				1 => $embeddedSearchSetting->name,
				'isAdminFacing' => true,
			]);
		}
		return $usage;
	}

	public function getLinkedObjectStructure(): array {
		return [
			[
				'object' => 'EmbeddedSearchSetting',
				'class' => ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchSetting.php',
				'linkingProperty' => 'captchaSettingId',
				'objectName' => 'Embedded Search Setting',
				'objectNamePlural' => 'Embedded Search Settings',
			],
		];
	}

	/** @noinspection PhpUnused */
	function validateProviderUnchanged(): array {
		$validationResults = [
			'validatedOk' => true,
			'errors' => [],
		];
		if (!array_key_exists($this->provider, CaptchaProviderFactory::getAvailableProviders())) {
			$validationResults['validatedOk'] = false;
			$validationResults['errors'][] = translate([
				'text' => 'Please choose a supported captcha provider.',
				'isAdminFacing' => true,
			]);
			return $validationResults;
		}
		if (!empty($this->id)) {
			$savedSetting = new CaptchaSetting();
			$savedSetting->id = $this->id;
			if ($savedSetting->find(true) && $savedSetting->provider != $this->provider) {
				$validationResults['validatedOk'] = false;
				$validationResults['errors'][] = translate([
					'text' => 'The provider of saved captcha settings cannot be changed. Create new settings for the other provider instead.',
					'isAdminFacing' => true,
				]);
			}
		}
		return $validationResults;
	}

	public function getProvider(): ?CaptchaProvider {
		return CaptchaProviderFactory::create($this);
	}

	static function getSettingsById($id): ?CaptchaSetting {
		if (empty($id) || $id == -1) {
			return null;
		}
		$setting = new CaptchaSetting();
		$setting->id = $id;
		if ($setting->find(true)) {
			return $setting;
		}
		return null;
	}

	/**
	 * @return string[] Captcha setting names keyed by id, for settings that let an administrator pick one.
	 */
	static function getSettingNames(): array {
		$names = [];
		$setting = new CaptchaSetting();
		$setting->orderBy('name');
		$setting->find();
		while ($setting->fetch()) {
			$names[$setting->id] = $setting->name . ' (' . (CaptchaProviderFactory::getAvailableProviders()[$setting->provider] ?? $setting->provider) . ')';
		}
		return $names;
	}
}
