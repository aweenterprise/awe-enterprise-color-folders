<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\AppInfo;

use OCA\AweFolderColors\Listener\CacheEntriesRemovedListener;
use OCA\AweFolderColors\Listener\LoadFilesScriptListener;
use OCA\AweFolderColors\Listener\SabrePluginAddListener;
use OCA\DAV\Events\SabrePluginAddEvent;
use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Files\Cache\CacheEntriesRemovedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'awe_foldercolors';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(LoadAdditionalScriptsEvent::class, LoadFilesScriptListener::class);
		$context->registerEventListener(SabrePluginAddEvent::class, SabrePluginAddListener::class);
		$context->registerEventListener(CacheEntriesRemovedEvent::class, CacheEntriesRemovedListener::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
	}
}
