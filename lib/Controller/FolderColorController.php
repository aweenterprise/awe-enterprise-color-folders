<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace OCA\AweFolderColors\Controller;

use OCA\AweFolderColors\Service\ColorService;
use OCA\AweFolderColors\Service\FolderAccess;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use OCP\IUserSession;

class FolderColorController extends OCSController {
	public function __construct(
		string $appName,
		IRequest $request,
		private IUserSession $userSession,
		private FolderAccess $access,
		private ColorService $colors,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Set the color of a folder
	 *
	 * @param int $fileId File id of the folder
	 * @param string $color One of red, orange, yellow, green, blue, purple, gray
	 * @return DataResponse<Http::STATUS_OK, array{fileId: int, color: string}, array{}>
	 * @throws OCSBadRequestException Unknown color
	 * @throws OCSForbiddenException No permission to edit the folder
	 * @throws OCSNotFoundException Folder not found
	 *
	 * 200: Color saved
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PUT', url: '/api/v1/folders/{fileId}', requirements: ['fileId' => '\d+'])]
	public function set(int $fileId, string $color = ''): DataResponse {
		$this->assertEditableFolder($fileId);
		if (!in_array($color, ColorService::COLORS, true)) {
			throw new OCSBadRequestException('Unknown color');
		}
		$this->colors->setColor($fileId, $color);
		return new DataResponse(['fileId' => $fileId, 'color' => $color]);
	}

	/**
	 * Remove the color of a folder
	 *
	 * @param int $fileId File id of the folder
	 * @return DataResponse<Http::STATUS_OK, array{fileId: int, color: string}, array{}>
	 * @throws OCSForbiddenException No permission to edit the folder
	 * @throws OCSNotFoundException Folder not found
	 *
	 * 200: Color removed
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/api/v1/folders/{fileId}', requirements: ['fileId' => '\d+'])]
	public function remove(int $fileId): DataResponse {
		$this->assertEditableFolder($fileId);
		$this->colors->removeColors([$fileId]);
		return new DataResponse(['fileId' => $fileId, 'color' => '']);
	}

	/**
	 * A folder the user cannot see is reported exactly like one that does not exist.
	 */
	private function assertEditableFolder(int $fileId): void {
		$user = $this->userSession->getUser();
		if ($user === null) {
			throw new OCSForbiddenException();
		}

		match ($this->access->check($user->getUID(), $fileId)) {
			FolderAccess::EDITABLE => null,
			FolderAccess::READ_ONLY => throw new OCSForbiddenException('You are not allowed to edit this folder'),
			default => throw new OCSNotFoundException('Folder not found'),
		};
	}
}
