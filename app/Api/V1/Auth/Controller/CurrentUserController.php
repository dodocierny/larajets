<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Controller;

use App\Api\Common\Controller\BaseApiController;
use App\Api\Common\Security\Attribute\AuthUser;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Api\V1\Auth\Request\LocaleChangeRequest;
use App\Api\V1\Auth\Request\PasswordChangeRequest;
use App\Api\V1\Auth\Service\AuthResponseMapper;
use App\Api\V1\User\Service\UserResponseMapper;
use App\Auth\Data\AuthUserData;
use App\Auth\Exception\CurrentPasswordMismatchException;
use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Service\CurrentUserService;
use App\User\Exception\UserNotFoundException;
use Illuminate\Http\JsonResponse;

readonly class CurrentUserController extends BaseApiController
{
    public function __construct(
        private CurrentUserService $currentUserService,
        private AuthResponseMapper $authResponseMapper,
        private UserResponseMapper $responseMapper,
        private ApiResponseFactory $responseFactory,
    ) {
    }

    /**
     * @throws UserNotFoundException
     */
    public function getCurrentUser(#[AuthUser] AuthUserData $authUser): JsonResponse
    {
        $currentUser = $this->currentUserService->getCurrentUser($authUser);

        return $this->responseFactory->ok($this->authResponseMapper->mapCurrentUser($currentUser));
    }

    /**
     * @throws UserNotFoundException
     */
    public function changeLocale(#[AuthUser] AuthUserData $authUser, LocaleChangeRequest $request): JsonResponse
    {
        $user = $this->currentUserService->changeLocale($authUser, $request->locale);

        return $this->responseFactory->ok($this->responseMapper->mapUser($user));
    }

    /**
     * @throws CurrentPasswordMismatchException
     * @throws PasswordTooShortException
     * @throws UserNotFoundException
     */
    public function changePassword(#[AuthUser] AuthUserData $authUser, PasswordChangeRequest $request): JsonResponse
    {
        $this->currentUserService->changePassword($authUser, $request->currentPassword, $request->newPassword);

        return $this->responseFactory->ok(null);
    }
}
