<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\Service;

use OCP\Files\Folder;
use OCP\Files\IRootFolder;

/**
 * The one place that decides who may change the color of a folder.
 */
class FolderAccess {
	public const NOT_FOUND = 0;
	public const READ_ONLY = 1;
	public const EDITABLE = 2;

	public function __construct(
		private IRootFolder $rootFolder,
	) {
	}

	/**
	 * @return self::NOT_FOUND|self::READ_ONLY|self::EDITABLE
	 */
	public function check(string $userId, int $fileId): int {
		// The same folder can be reachable several times with different permissions
		$access = self::NOT_FOUND;
		foreach ($this->rootFolder->getUserFolder($userId)->getById($fileId) as $node) {
			if (!($node instanceof Folder) || !$node->isReadable()) {
				continue;
			}
			if ($node->isUpdateable()) {
				return self::EDITABLE;
			}
			$access = self::READ_ONLY;
		}
		return $access;
	}
}
