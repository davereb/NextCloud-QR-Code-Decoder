<?php

declare(strict_types=1);

namespace OCA\QRDecoder\Service;

use OCA\QRDecoder\AppInfo\Application;
use OCP\Files\File;
use OCP\IAppConfig;
use OCP\IL10N;
use Psr\Log\LoggerInterface;

/**
 * Chooses a decoder and decodes QR codes locally. Nothing leaves the server.
 *
 * - "auto" (default): ZBar when zbarimg is installed, otherwise the bundled
 *   PHP decoder. If ZBar fails, the PHP decoder is tried.
 * - "php" / "zbar": force one decoder
 *   (occ config:app:set qrdecoder decoder --value=php).
 */
class DecodeService {
	/** Largest file we will try to decode. */
	public const MAX_BYTES = 50 * 1024 * 1024;

	public function __construct(
		private ZbarDecoder $zbar,
		private PhpDecoder $php,
		private IAppConfig $appConfig,
		private IL10N $l10n,
		private LoggerInterface $logger,
	) {
	}

	public static function isImageMime(string $mime): bool {
		// SVG is never decoded: rendering untrusted SVG is risky.
		return str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml';
	}

	/**
	 * @return array{decoder: string, codes: list<array{type: string, data: string, encoding: string}>}
	 */
	public function decode(File $file): array {
		$mime = $file->getMimetype();
		if (!self::isImageMime($mime)) {
			throw new DecodeException($this->l10n->t('This file type is not supported'), 415);
		}
		if ($file->getSize() > self::MAX_BYTES) {
			throw new DecodeException($this->l10n->t('The image is too large to decode'), 413);
		}

		$mode = $this->appConfig->getValueString(Application::APP_ID, 'decoder', 'auto');
		$useZbar = match ($mode) {
			'zbar' => true,
			'php' => false,
			default => $this->zbar->isAvailable(),
		};

		if ($useZbar) {
			if (!$this->zbar->isAvailable()) {
				throw new DecodeException($this->l10n->t('zbarimg is not installed on the server. Ask your administrator to install ZBar.'), 500);
			}
			try {
				return ['decoder' => 'zbar', 'codes' => $this->zbar->decode($file)];
			} catch (DecodeException $e) {
				throw $e;
			} catch (\Throwable $e) {
				if ($mode === 'zbar') {
					throw $e;
				}
				$this->logger->warning('zbarimg failed, falling back to the PHP decoder', ['exception' => $e]);
			}
		}

		if (!PhpDecoder::isAvailable()) {
			throw new DecodeException($this->l10n->t('The PHP GD extension is missing. Ask your administrator to install php-gd or ZBar.'), 500);
		}
		if (!PhpDecoder::supportsMime($mime)) {
			throw new DecodeException($this->l10n->t('The built-in decoder cannot read this image type. Installing ZBar on the server adds support for more formats.'), 415);
		}

		return ['decoder' => 'php', 'codes' => $this->php->decode($file->getContent())];
	}
}
