<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\Dav;

use OCA\AweFolderColors\Service\ColorService;
use OCA\AweFolderColors\Service\FolderAccess;
use OCA\DAV\Connector\Sabre\Directory;
use OCP\IUserSession;
use Sabre\DAV\ICollection;
use Sabre\DAV\INode;
use Sabre\DAV\PropFind;
use Sabre\DAV\Server;
use Sabre\DAV\ServerPlugin;

/**
 * Adds the folder color to WebDAV listings. Sabre only asks for properties of
 * nodes the current user can already access.
 */
class ColorPlugin extends ServerPlugin {
	public const COLOR = '{http://nextcloud.org/ns}awe-foldercolors-color';
	public const EDITABLE = '{http://nextcloud.org/ns}awe-foldercolors-editable';

	/** @var array<int, string> color by folder id, '' for none */
	private array $cache = [];

	public function __construct(
		private ColorService $colors,
		private FolderAccess $access,
		private IUserSession $userSession,
	) {
	}

	#[\Override]
	public function initialize(Server $server): void {
		$server->on('preloadCollection', $this->preload(...));
		$server->on('propFind', $this->propFind(...));
	}

	/** Load the colors of all sub folders with one query */
	private function preload(PropFind $propFind, ICollection $collection): void {
		if (!($collection instanceof Directory) || $propFind->getStatus(self::COLOR) === null) {
			return;
		}
		$ids = [(int)$collection->getId()];
		foreach ($collection->getChildren() as $child) {
			if ($child instanceof Directory) {
				$ids[] = (int)$child->getId();
			}
		}
		$found = $this->colors->getColors($ids);
		foreach ($ids as $id) {
			$this->cache[$id] = $found[$id] ?? '';
		}
	}

	private function propFind(PropFind $propFind, INode $node): void {
		if (!($node instanceof Directory)) {
			return;
		}
		$propFind->handle(self::COLOR, function () use ($node): string {
			$id = (int)$node->getId();
			return $this->cache[$id] ??= $this->colors->getColors([$id])[$id] ?? '';
		});
		$propFind->handle(self::EDITABLE, function () use ($node): string {
			return $this->isEditable($node) ? '1' : '0';
		});
	}

	private function isEditable(Directory $node): bool {
		$info = $node->getFileInfo();
		if ($info->getInternalPath() !== '') {
			return $info->isUpdateable();
		}
		// For the root of a share or Team folder, listings report whether the
		// mount can be renamed, not whether its content may be edited
		$user = $this->userSession->getUser();
		return $user !== null
			&& $this->access->check($user->getUID(), (int)$node->getId()) === FolderAccess::EDITABLE;
	}
}
