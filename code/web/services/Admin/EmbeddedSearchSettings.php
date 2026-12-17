<?php

require_once ROOT_DIR . '/services/Admin/ObjectEditor.php';
require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchSetting.php';

class Admin_EmbeddedSearchSettings extends ObjectEditor {
	function getObjectType(): string {
		return 'EmbeddedSearchSetting';
	}

	function getToolName(): string {
		return 'EmbeddedSearchSettings';
	}

	function getPageTitle(): string {
		return 'Embedded Search Settings';
	}

	function getAllObjects($page, $recordsPerPage): array {
		$list = [];
		$object = new EmbeddedSearchSetting();
		$object->orderBy($this->getSort());
		$this->applyFilters($object);
		$object->limit(($page - 1) * $recordsPerPage, $recordsPerPage);
		$object->find();
		while ($object->fetch()) {
			$list[$object->id] = clone $object;
		}
		return $list;
	}

	function getDefaultSort(): string {
		return 'name asc';
	}

	function getObjectStructure($context = ''): array {
		return EmbeddedSearchSetting::getObjectStructure($context);
	}

	function getPrimaryKeyColumn(): string {
		return 'id';
	}

	function getIdKeyColumn(): string {
		return 'id';
	}

	function getAdditionalObjectActions(?DataObject $existingObject): array {
		if (empty($existingObject?->id)) {
			return [];
		}
		return [
			[
				'text' => 'Get Snippet',
				'url' => '/Admin/EmbeddedSearchSnippet?id=' . $existingObject->id,
			],
		];
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		$breadcrumbs[] = new Breadcrumb('/Admin/Home', 'Administration Home');
		$breadcrumbs[] = new Breadcrumb('/Admin/Home#searching', 'Searching');
		$breadcrumbs[] = new Breadcrumb('/Admin/EmbeddedSearchSettings', 'Embedded Search Settings');
		return $breadcrumbs;
	}

	function getActiveAdminSection(): string {
		return 'searching';
	}

	function canView(): bool {
		return UserAccount::userHasPermission('Administer Embedded Search Settings');
	}

	function getViewPermissions(): array {
		return ['Administer Embedded Search Settings'];
	}
}
