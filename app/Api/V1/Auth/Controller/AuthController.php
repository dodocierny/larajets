<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Controller;

use App\Api\Common\Controller\BaseApiController;
use App\Api\Common\Security\Attribute\AuthUser;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Api\V1\Auth\Request\LoginRequest;
use App\Api\V1\Auth\Service\AuthResponseMapper;
use App\Auth\Data\AuthUserData;
use App\Auth\Exception\InvalidCredentialsException;
use App\Auth\Exception\UserInactiveException;
use App\Auth\Service\AuthService;
use App\Company\Exception\CompanyDeactivatedException;
use Illuminate\Http\JsonResponse;

readonly class AuthController extends BaseApiController
{
    public function __construct(
        private AuthService $authService,
        private AuthResponseMapper $responseMapper,
        private ApiResponseFactory $responseFactory,
    ) {
    }

    /**
     * @throws CompanyDeactivatedException
     * @throws InvalidCredentialsException
     * @throws UserInactiveException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $accessToken = $this->authService->login($request->email, $request->password, $request->deviceName);

        return $this->responseFactory->ok($this->responseMapper->mapAccessToken($accessToken));
    }

    public function logout(#[AuthUser] AuthUserData $authUser): JsonResponse
    {
        $this->authService->logout($authUser);

        return $this->responseFactory->ok(null);
    }
}
