<?php

require_once ROOT_DIR . '/services/Admin/Admin.php';
require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchSetting.php';
require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchSnippet.php';

/**
 * Builds the search bar snippet of one Embedded Search Settings record for a library, for an administrator
 * to copy and hand to a partner website.
 */
class Admin_EmbeddedSearchSnippet extends Admin_Admin {
	function launch(): void {
		global $interface;
		$setting = new EmbeddedSearchSetting();
		$setting->id = (int)($_REQUEST['id'] ?? -1);
		if (!$setting->find(true)) {
			$interface->assign('snippetError', translate(['text' => 'The embedded search settings could not be found.', 'isAdminFacing' => true]));
			$this->display('embeddedSearchSnippet.tpl', 'Get Snippet');
			return;
		}
		$interface->assign('settingId', $setting->id);
		$interface->assign('settingName', $setting->name);

		$provider = CaptchaSetting::getSettingsById($setting->captchaSettingId)?->getProvider();
		$libraries = $this->getLibraries($setting);
		if ($provider == null) {
			$interface->assign('snippetError', translate(['text' => 'Choose captcha settings for these embedded search settings first.', 'isAdminFacing' => true]));
		} elseif (empty($libraries)) {
			$interface->assign('snippetError', translate(['text' => 'Assign at least one library to these embedded search settings first.', 'isAdminFacing' => true]));
		} else {
			$selectedLibraryId = array_key_exists($_REQUEST['libraryId'] ?? '', $libraries) ? $_REQUEST['libraryId'] : array_key_first($libraries);
			$snippet = new EmbeddedSearchSnippet($provider, EmbeddedSearchSetting::getCatalogUrl($libraries[$selectedLibraryId]));

			$libraryNames = [];
			foreach ($libraries as $libraryId => $library) {
				$libraryNames[$libraryId] = $library->displayName;
			}
			$interface->assign('libraryNames', $libraryNames);
			$interface->assign('selectedLibraryId', $selectedLibraryId);
			$interface->assign('snippet', $snippet->build());
		}
		$this->display('embeddedSearchSnippet.tpl', 'Get Snippet');
	}

	/**
	 * Libraries assigned to the settings that the active administrator can manage.
	 * @return Library[] keyed by library id
	 */
	private function getLibraries(EmbeddedSearchSetting $setting): array {
		$manageableLibraries = Library::getLibraryList(!UserAccount::userHasPermission('Administer All Libraries'));
		$libraries = [];
		foreach ($setting->libraries as $libraryId) {
			if (!array_key_exists($libraryId, $manageableLibraries)) {
				continue;
			}
			$library = new Library();
			$library->libraryId = $libraryId;
			if ($library->find(true)) {
				$libraries[$libraryId] = $library;
			}
		}
		return $libraries;
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		$breadcrumbs[] = new Breadcrumb('/Admin/Home', 'Administration Home');
		$breadcrumbs[] = new Breadcrumb('/Admin/Home#searching', 'Searching');
		$breadcrumbs[] = new Breadcrumb('/Admin/EmbeddedSearchSettings', 'Embedded Search Settings');
		$breadcrumbs[] = new Breadcrumb('', 'Get Snippet');
		return $breadcrumbs;
	}

	function getActiveAdminSection(): string {
		return 'searching';
	}

	function canView(): bool {
		return UserAccount::userHasPermission('Administer Embedded Search Settings');
	}
}
