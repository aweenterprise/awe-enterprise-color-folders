<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\Service;

use OCP\DB\Exception;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Storage of folder colors, one row per folder (file id).
 *
 * This class does no permission checks. Callers must make sure the current
 * user is allowed to see or change the folder.
 */
class ColorService {
	public const TABLE = 'awe_foldercolors';

	/** Must match the list in src/colors.js */
	public const COLORS = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'gray'];

	private const CHUNK = 1000;

	public function __construct(
		private IDBConnection $db,
	) {
	}

	/**
	 * @param int[] $fileIds
	 * @return array<int, string> color by file id, only for ids that have one
	 */
	public function getColors(array $fileIds): array {
		$colors = [];
		foreach (array_chunk($fileIds, self::CHUNK) as $chunk) {
			$query = $this->db->getQueryBuilder();
			$query->select('file_id', 'color')
				->from(self::TABLE)
				->where($query->expr()->in('file_id', $query->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)));
			$result = $query->executeQuery();
			while ($row = $result->fetch()) {
				$colors[(int)$row['file_id']] = (string)$row['color'];
			}
			$result->closeCursor();
		}
		return $colors;
	}

	public function setColor(int $fileId, string $color): void {
		if (!in_array($color, self::COLORS, true)) {
			throw new \InvalidArgumentException('Unknown color');
		}
		if ($this->update($fileId, $color) > 0) {
			return;
		}
		try {
			$query = $this->db->getQueryBuilder();
			$query->insert(self::TABLE)
				->values([
					'file_id' => $query->createNamedParameter($fileId, IQueryBuilder::PARAM_INT),
					'color' => $query->createNamedParameter($color),
				]);
			$query->executeStatement();
		} catch (Exception $e) {
			if ($e->getReason() !== Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
				throw $e;
			}
			// someone else inserted the row in the meantime
			$this->update($fileId, $color);
		}
	}

	/**
	 * @param int[] $fileIds
	 */
	public function removeColors(array $fileIds): void {
		foreach (array_chunk($fileIds, self::CHUNK) as $chunk) {
			$query = $this->db->getQueryBuilder();
			$query->delete(self::TABLE)
				->where($query->expr()->in('file_id', $query->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)));
			$query->executeStatement();
		}
	}

	/**
	 * @return int[] up to $limit file ids greater than $after, ascending
	 */
	public function getFileIdsAfter(int $after, int $limit): array {
		$query = $this->db->getQueryBuilder();
		$query->select('file_id')
			->from(self::TABLE)
			->where($query->expr()->gt('file_id', $query->createNamedParameter($after, IQueryBuilder::PARAM_INT)))
			->orderBy('file_id', 'ASC')
			->setMaxResults($limit);
		$result = $query->executeQuery();
		$ids = [];
		while ($row = $result->fetch()) {
			$ids[] = (int)$row['file_id'];
		}
		$result->closeCursor();
		return $ids;
	}

	private function update(int $fileId, string $color): int {
		$query = $this->db->getQueryBuilder();
		$query->update(self::TABLE)
			->set('color', $query->createNamedParameter($color))
			->where($query->expr()->eq('file_id', $query->createNamedParameter($fileId, IQueryBuilder::PARAM_INT)));
		return $query->executeStatement();
	}
}
