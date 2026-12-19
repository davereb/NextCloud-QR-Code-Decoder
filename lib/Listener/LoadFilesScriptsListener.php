<?php

declare(strict_types=1);

namespace OCA\QRDecoder\Listener;

use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCA\QRDecoder\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/**
 * @template-implements IEventListener<LoadAdditionalScriptsEvent>
 */
class LoadFilesScriptsListener implements IEventListener {
	public function handle(Event $event): void {
		if (!($event instanceof LoadAdditionalScriptsEvent)) {
			return;
		}
		// Sidebar tabs must be registered from an init script (js/qrdecoder-main.js).
		Util::addInitScript(Application::APP_ID, 'qrdecoder-main');
	}
}
