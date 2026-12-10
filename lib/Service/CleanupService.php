<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\Service;

use OCP\Files\Cache\IFileAccess;

/**
 * Removes colors of folders that no longer exist.
 */
class CleanupService {
	public function __construct(
		private ColorService $colors,
		private IFileAccess $fileAccess,
	) {
	}

	/**
	 * Remove the colors of those ids that are really gone. Moving a folder
	 * between storages (for example into a trash bin) reports a removal too,
	 * but keeps the file id, so the color has to stay.
	 *
	 * @param int[] $fileIds ids that have a color stored
	 */
	public function removeIfGone(array $fileIds): void {
		if ($fileIds === []) {
			return;
		}
		$existing = [];
		foreach (array_chunk($fileIds, 1000) as $chunk) {
			foreach ($this->fileAccess->getByFileIds($chunk) as $entry) {
				$existing[] = $entry->getId();
			}
		}
		$this->colors->removeColors(array_values(array_diff($fileIds, $existing)));
	}
}
