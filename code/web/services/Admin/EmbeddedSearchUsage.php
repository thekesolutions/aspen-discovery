<?php

require_once ROOT_DIR . '/services/Admin/ObjectEditor.php';
require_once ROOT_DIR . '/sys/EmbeddedSearch/EmbeddedSearchUsage.php';

/**
 * Read-only list of the daily embedded search counts.
 */
class Admin_EmbeddedSearchUsage extends ObjectEditor {
	function getObjectType(): string {
		return 'EmbeddedSearchUsage';
	}

	function getToolName(): string {
		return 'EmbeddedSearchUsage';
	}

	function getPageTitle(): string {
		return 'Embedded Search Usage';
	}

	function getAllObjects($page, $recordsPerPage): array {
		$list = [];
		$object = new EmbeddedSearchUsage();
		if (!UserAccount::userHasPermission('Administer All Libraries')) {
			$object->whereAddIn('libraryId', array_keys(Library::getLibraryList(true)), false);
		}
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
		return 'year desc, month desc, day desc, count desc';
	}

	function getObjectStructure($context = ''): array {
		return EmbeddedSearchUsage::getObjectStructure($context);
	}

	function getPrimaryKeyColumn(): string {
		return 'id';
	}

	function getIdKeyColumn(): string {
		return 'id';
	}

	public function canAddNew(): bool {
		return false;
	}

	public function canEdit(): bool {
		return false;
	}

	public function canCompare(): bool {
		return false;
	}

	public function canDelete(): bool {
		return false;
	}

	public function canBatchEdit(): bool {
		return false;
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		$breadcrumbs[] = new Breadcrumb('/Admin/Home', 'Administration Home');
		$breadcrumbs[] = new Breadcrumb('/Admin/Home#searching', 'Searching');
		$breadcrumbs[] = new Breadcrumb('/Admin/EmbeddedSearchUsage', 'Embedded Search Usage');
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
