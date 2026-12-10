<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\BackgroundJob;

use OCA\AweFolderColors\Service\CleanupService;
use OCA\AweFolderColors\Service\ColorService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;

/**
 * Safety net for folders that disappear without an event, for example when a
 * whole storage is removed together with its user.
 */
class PruneColors extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private ColorService $colors,
		private CleanupService $cleanup,
	) {
		parent::__construct($time);
		$this->setInterval(24 * 60 * 60);
		$this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
	}

	#[\Override]
	protected function run($argument): void {
		$after = 0;
		while (($ids = $this->colors->getFileIdsAfter($after, 1000)) !== []) {
			$this->cleanup->removeIfGone($ids);
			$after = $ids[count($ids) - 1];
		}
	}
}
