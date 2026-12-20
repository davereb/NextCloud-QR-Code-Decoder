<?php

declare(strict_types=1);

namespace OCA\QRDecoder\Service;

use OCA\QRDecoder\Vendor\chillerlan\QRCode\Common\GDLuminanceSource;
use OCA\QRDecoder\Vendor\chillerlan\QRCode\QRCode;
use OCA\QRDecoder\Vendor\chillerlan\QRCode\QRCodeException;
use OCA\QRDecoder\Vendor\chillerlan\QRCode\QROptions;
use OCP\IL10N;

/**
 * Decodes QR codes in pure PHP (bundled ZXing port) using only GD.
 *
 * GD is used on purpose instead of ImageMagick: it cannot open SVG, PDF,
 * PostScript or other formats that ImageMagick delegates to external
 * programs, so hostile files have far less to attack.
 */
class PhpDecoder {
	/** Refuse images with more pixels than this before GD unpacks them. */
	public const MAX_PIXELS = 30_000_000;

	/** Longest side images are scaled to before decoding (memory and speed). */
	private const WORKING_SIZE = 1600;

	/** A second, smaller size that often helps with large, soft photos. */
	private const SMALL_SIZE = 900;

	public function __construct(
		private IL10N $l10n,
	) {
	}

	public static function isAvailable(): bool {
		return extension_loaded('gd') && function_exists('imagecreatefromstring');
	}

	public static function supportedMimes(): array {
		if (!self::isAvailable()) {
			return [];
		}
		$types = imagetypes();
		$mimes = [];
		if ($types & IMG_PNG) {
			$mimes[] = 'image/png';
		}
		if ($types & IMG_JPG) {
			$mimes[] = 'image/jpeg';
		}
		if ($types & IMG_GIF) {
			$mimes[] = 'image/gif';
		}
		if ($types & IMG_WEBP) {
			$mimes[] = 'image/webp';
		}
		if ($types & IMG_BMP) {
			$mimes[] = 'image/bmp';
			$mimes[] = 'image/x-ms-bmp';
		}
		if (defined('IMG_AVIF') && ($types & IMG_AVIF)) {
			$mimes[] = 'image/avif';
		}
		return $mimes;
	}

	public static function supportsMime(string $mime): bool {
		return in_array($mime, self::supportedMimes(), true);
	}

	/**
	 * @return list<array{type: string, data: string, encoding: string}>
	 */
	public function decode(string $imageData): array {
		$size = @getimagesizefromstring($imageData);
		if ($size === false) {
			throw new DecodeException($this->l10n->t('The image could not be read'), 415);
		}
		if ($size[0] * $size[1] > self::MAX_PIXELS) {
			throw new DecodeException($this->l10n->t('The image has too many pixels for the built-in decoder. Installing ZBar on the server lifts this limit.'), 413);
		}

		$original = @imagecreatefromstring($imageData);
		unset($imageData);
		if ($original === false) {
			throw new DecodeException($this->l10n->t('The image could not be read'), 415);
		}

		try {
			$working = self::flatten($original, self::WORKING_SIZE);
			$small = max(imagesx($original), imagesy($original)) > self::SMALL_SIZE * 1.3
				? self::flatten($original, self::SMALL_SIZE)
				: null;
		} finally {
			imagedestroy($original);
		}

		// Try a few common preparations, cheapest and most likely first.
		$attempts = [
			[$working, []],
			[$working, ['readerGrayscale' => true, 'readerIncreaseContrast' => true]],
			[$small, []],
			[$working, ['readerInvertColors' => true]],
		];

		try {
			foreach ($attempts as [$image, $settings]) {
				if ($image === null) {
					continue;
				}
				$text = $this->tryDecode($image, $settings);
				if ($text !== null) {
					return [self::toCode($text)];
				}
			}
		} finally {
			imagedestroy($working);
			if ($small !== null) {
				imagedestroy($small);
			}
		}

		return [];
	}

	private function tryDecode(\GdImage $image, array $settings): ?string {
		// The luminance source applies filters in place, so work on a copy.
		$copy = imagecreatetruecolor(imagesx($image), imagesy($image));
		imagecopy($copy, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

		try {
			$options = new QROptions(['readerUseImagickIfAvailable' => false] + $settings);
			$result = (new QRCode($options))->readFromSource(new GDLuminanceSource($copy, $options));
			$text = (string)$result;
			return $text === '' ? null : $text;
		} catch (QRCodeException) {
			return null; // no code found with this preparation
		} finally {
			imagedestroy($copy);
		}
	}

	/**
	 * Copy onto a white background (so transparent PNGs work) and scale down
	 * so the longest side is at most $maxSide.
	 */
	private static function flatten(\GdImage $source, int $maxSide): \GdImage {
		$width = imagesx($source);
		$height = imagesy($source);
		$scale = min(1.0, $maxSide / max($width, $height));
		$newWidth = max(1, (int)round($width * $scale));
		$newHeight = max(1, (int)round($height * $scale));

		$target = imagecreatetruecolor($newWidth, $newHeight);
		imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
		imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
		return $target;
	}

	/**
	 * @return array{type: string, data: string, encoding: string}
	 */
	private static function toCode(string $text): array {
		if (mb_check_encoding($text, 'UTF-8')) {
			return ['type' => 'QR-Code', 'data' => $text, 'encoding' => 'text'];
		}
		return ['type' => 'QR-Code', 'data' => base64_encode($text), 'encoding' => 'base64'];
	}
}
