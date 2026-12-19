<?php

declare(strict_types=1);

namespace OCA\QRDecoder\Controller;

use OCA\QRDecoder\Service\DecodeException;
use OCA\QRDecoder\Service\DecodeService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\File;
use OCP\Files\IRootFolder;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class DecodeController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
		private DecodeService $decoder,
		private IL10N $l10n,
		private LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Decode all QR codes in one of the current user's image files.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/decode/{fileId}')]
	public function decode(int $fileId): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => $this->l10n->t('Not logged in')], Http::STATUS_UNAUTHORIZED);
		}

		// Looking the file up in the user's own folder means users can only
		// decode files they can already see.
		$node = $this->rootFolder->getUserFolder($user->getUID())->getFirstNodeById($fileId);
		if (!($node instanceof File) || !$node->isReadable()) {
			return new JSONResponse(['error' => $this->l10n->t('File not found')], Http::STATUS_NOT_FOUND);
		}

		try {
			$codes = $this->decoder->decode($node);
		} catch (DecodeException $e) {
			return new JSONResponse(['error' => $e->getMessage()], $e->getStatus());
		} catch (\Throwable $e) {
			$this->logger->error('QR decoding failed', ['exception' => $e, 'fileId' => $fileId]);
			return new JSONResponse(['error' => $this->l10n->t('Decoding failed')], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		return new JSONResponse(['codes' => $codes]);
	}
}
