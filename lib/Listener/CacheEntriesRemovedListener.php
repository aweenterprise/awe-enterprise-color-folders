<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\Listener;

use OCA\AweFolderColors\Service\CleanupService;
use OCA\AweFolderColors\Service\ColorService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Files\Cache\CacheEntriesRemovedEvent;
use Psr\Log\LoggerInterface;

/**
 * @template-implements IEventListener<CacheEntriesRemovedEvent>
 */
class CacheEntriesRemovedListener implements IEventListener {
	public function __construct(
		private ColorService $colors,
		private CleanupService $cleanup,
		private LoggerInterface $logger,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if (!($event instanceof CacheEntriesRemovedEvent)) {
			return;
		}
		// Deleting files must never fail because of a folder color
		try {
			$ids = [];
			foreach ($event->getCacheEntryRemovedEvents() as $removed) {
				$ids[] = $removed->getFileId();
			}
			if ($ids !== []) {
				$this->cleanup->removeIfGone(array_keys($this->colors->getColors($ids)));
			}
		} catch (\Throwable $e) {
			$this->logger->warning('Could not clean up folder colors', ['app' => 'awe_foldercolors', 'exception' => $e]);
		}
	}
}
