<?php

declare(strict_types=1);

namespace App\Api\V1\User\Controller;

use App\Api\Common\Controller\BaseApiController;
use App\Api\Common\Security\Attribute\AuthUser;
use App\Api\Common\Transport\Request\SortParameterParser;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Api\V1\User\Request\UserCreateRequest;
use App\Api\V1\User\Request\UserListRequest;
use App\Api\V1\User\Request\UserUpdateRequest;
use App\Api\V1\User\Service\UserResponseMapper;
use App\Api\V1\User\Service\UserSortMapper;
use App\Auth\Data\AuthUserData;
use App\Auth\Exception\AuthUserWithoutCompanyException;
use App\Auth\Exception\PasswordTooShortException;
use App\Common\Exception\AccessDeniedException;
use App\Company\Exception\CompanyReadonlyException;
use App\User\Data\UserCreateData;
use App\User\Data\UserListCriteria;
use App\User\Data\UserUpdateData;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use App\User\Exception\UserLimitReachedException;
use App\User\Exception\UserNotFoundException;
use App\User\Exception\UserWithoutCompanyRoleException;
use App\User\Service\UserService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

readonly class UserController extends BaseApiController
{
    public function __construct(
        private UserService $userService,
        private SortParameterParser $sortParameterParser,
        private UserSortMapper $sortMapper,
        private UserResponseMapper $responseMapper,
        private ApiResponseFactory $responseFactory,
    ) {
    }

    /**
     * @throws AuthUserWithoutCompanyException
     */
    public function listUsers(#[AuthUser] AuthUserData $authUser, UserListRequest $request): JsonResponse
    {
        $page = $this->userService->listUsers($authUser, new UserListCriteria(
            search: $request->search,
            isActive: $request->isActive,
            sort: $this->sortMapper->mapField($this->sortParameterParser->parseField($request->sort)),
            sortDirection: $this->sortParameterParser->parseDirection($request->sort),
            page: $request->page,
            perPage: $request->perPage,
        ));

        return $this->responseFactory->page($this->responseMapper->mapUsers($page->items), $page);
    }

    /**
     * @throws AuthUserWithoutCompanyException
     * @throws UserNotFoundException
     */
    public function getUser(#[AuthUser] AuthUserData $authUser, string $userId): JsonResponse
    {
        $user = $this->userService->getUser($authUser, $userId);

        return $this->responseFactory->ok($this->responseMapper->mapUser($user));
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     * @throws PasswordTooShortException
     * @throws UserEmailTakenException
     * @throws UserLimitReachedException
     * @throws UserWithoutCompanyRoleException
     */
    public function createUser(#[AuthUser] AuthUserData $authUser, UserCreateRequest $request): JsonResponse
    {
        $user = $this->userService->createUser($authUser, new UserCreateData(
            name: $request->name,
            email: $request->email,
            password: $request->password,
            companyRoles: array_map(CompanyRole::from(...), $request->companyRoles),
        ));

        return $this->responseFactory->ok($this->responseMapper->mapUser($user), Response::HTTP_CREATED);
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     * @throws UserLimitReachedException
     * @throws UserNotFoundException
     * @throws UserWithoutCompanyRoleException
     */
    public function updateUser(#[AuthUser] AuthUserData $authUser, string $userId, UserUpdateRequest $request): JsonResponse
    {
        $user = $this->userService->updateUser($authUser, $userId, new UserUpdateData(
            name: $request->name,
            isActive: $request->isActive,
            companyRoles: array_map(CompanyRole::from(...), $request->companyRoles),
        ));

        return $this->responseFactory->ok($this->responseMapper->mapUser($user));
    }
}
