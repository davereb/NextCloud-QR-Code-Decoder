<?php

declare(strict_types=1);

namespace OCA\QRDecoder\Service;

use OCA\QRDecoder\AppInfo\Application;
use OCP\Files\File;
use OCP\IAppConfig;
use OCP\IBinaryFinder;
use OCP\IL10N;
use OCP\ITempManager;

/**
 * Decodes QR codes with ZBar's zbarimg, when it is installed on the server.
 * More tolerant of blurry or angled photos than the PHP decoder, finds
 * several codes per image, and reads more formats (through ImageMagick).
 */
class ZbarDecoder {
	/** Seconds before zbarimg is killed. */
	public const TIMEOUT = 20;

	/** zbarimg exit code for "ran fine, found no codes". */
	private const EXIT_NO_SYMBOLS = 4;

	public function __construct(
		private ITempManager $tempManager,
		private IBinaryFinder $binaryFinder,
		private IAppConfig $appConfig,
		private IL10N $l10n,
	) {
	}

	public function isAvailable(): bool {
		return $this->findZbarimg() !== null;
	}

	/**
	 * @return list<array{type: string, data: string, encoding: string}>
	 */
	public function decode(File $file): array {
		$binary = $this->findZbarimg();
		if ($binary === null) {
			throw new \RuntimeException('zbarimg is not available');
		}

		// Copy the file to a local temp file. This works the same for local,
		// external and encrypted storage.
		$extension = pathinfo($file->getName(), PATHINFO_EXTENSION);
		$tmp = $this->tempManager->getTemporaryFile($extension !== '' ? '.' . $extension : '');
		if ($tmp === false) {
			throw new \RuntimeException('Could not create temporary file');
		}

		try {
			$in = $file->fopen('r');
			$out = fopen($tmp, 'wb');
			if ($in === false || $out === false) {
				throw new \RuntimeException('Could not copy file for decoding');
			}
			stream_copy_to_stream($in, $out);
			fclose($in);
			fclose($out);

			[$exitCode, $stdout, $stderr] = $this->run([
				$binary, '--xml', '--quiet', '-Sdisable', '-Sqrcode.enable', $tmp,
			]);
		} finally {
			@unlink($tmp);
		}

		if ($exitCode === self::EXIT_NO_SYMBOLS) {
			return [];
		}
		if ($exitCode !== 0) {
			throw new \RuntimeException('zbarimg exited with code ' . $exitCode . ': ' . trim($stderr));
		}

		return self::parseXml($stdout);
	}

	/**
	 * Parse zbarimg --xml output.
	 *
	 * @return list<array{type: string, data: string, encoding: string}>
	 */
	public static function parseXml(string $xml): array {
		if (trim($xml) === '') {
			return [];
		}

		$previous = libxml_use_internal_errors(true);
		$doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
		libxml_use_internal_errors($previous);
		if ($doc === false) {
			throw new \RuntimeException('Could not parse zbarimg output');
		}

		$codes = [];
		foreach ($doc->xpath('//*[local-name()="symbol"]') ?: [] as $symbol) {
			$dataNodes = $symbol->xpath('./*[local-name()="data"]') ?: [];
			if ($dataNodes === []) {
				continue;
			}
			$data = (string)$dataNodes[0];
			$encoding = 'text';

			// zbar marks binary payloads as base64.
			if ((string)$dataNodes[0]['format'] === 'base64') {
				$decoded = base64_decode($data, true);
				if ($decoded !== false && mb_check_encoding($decoded, 'UTF-8')) {
					$data = $decoded;
				} else {
					$encoding = 'base64';
				}
			}

			$codes[] = [
				'type' => (string)$symbol['type'],
				'data' => $data,
				'encoding' => $encoding,
			];
		}
		return $codes;
	}

	private function findZbarimg(): ?string {
		$configured = $this->appConfig->getValueString(Application::APP_ID, 'zbarimg_path', '');
		if ($configured !== '') {
			return is_executable($configured) ? $configured : null;
		}
		$found = $this->binaryFinder->findBinaryPath('zbarimg');
		return is_string($found) && $found !== '' ? $found : null;
	}

	/**
	 * Run a command without a shell, with a timeout.
	 *
	 * @param list<string> $command
	 * @return array{0: int, 1: string, 2: string} exit code, stdout, stderr
	 */
	private function run(array $command): array {
		$descriptors = [
			0 => ['file', '/dev/null', 'r'],
			1 => ['pipe', 'w'],
			2 => ['pipe', 'w'],
		];
		$process = proc_open($command, $descriptors, $pipes);
		if (!is_resource($process)) {
			throw new \RuntimeException('Could not start zbarimg');
		}

		stream_set_blocking($pipes[1], false);
		stream_set_blocking($pipes[2], false);
		$stdout = '';
		$stderr = '';
		$deadline = microtime(true) + self::TIMEOUT;
		$exitCode = -1;

		while (true) {
			$stdout .= stream_get_contents($pipes[1]);
			$stderr .= stream_get_contents($pipes[2]);
			$status = proc_get_status($process);
			if (!$status['running']) {
				$exitCode = $status['exitcode'];
				break;
			}
			if (microtime(true) > $deadline) {
				proc_terminate($process, 9);
				fclose($pipes[1]);
				fclose($pipes[2]);
				proc_close($process);
				throw new DecodeException($this->l10n->t('Decoding took too long'), 504);
			}
			$read = [$pipes[1], $pipes[2]];
			$write = null;
			$except = null;
			@stream_select($read, $write, $except, 0, 100000);
		}

		$stdout .= stream_get_contents($pipes[1]);
		$stderr .= stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		proc_close($process);

		return [$exitCode, $stdout, $stderr];
	}
}
