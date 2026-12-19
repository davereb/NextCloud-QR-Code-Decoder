<?php

declare(strict_types=1);

namespace OCA\QRDecoder\Service;

/**
 * An error whose message is safe to show to the user.
 */
class DecodeException extends \RuntimeException {
	public function __construct(string $message, private int $status = 400) {
		parent::__construct($message);
	}

	public function getStatus(): int {
		return $this->status;
	}
}
