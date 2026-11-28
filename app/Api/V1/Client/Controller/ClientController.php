<?php

declare(strict_types=1);

namespace App\Api\V1\Client\Controller;

use App\Api\Common\Controller\BaseApiController;
use App\Api\Common\Security\Attribute\AuthUser;
use App\Api\Common\Transport\Request\SortParameterParser;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Api\V1\Client\Request\ClientCreateRequest;
use App\Api\V1\Client\Request\ClientListRequest;
use App\Api\V1\Client\Request\ClientUpdateRequest;
use App\Api\V1\Client\Service\ClientResponseMapper;
use App\Api\V1\Client\Service\ClientSortMapper;
use App\Auth\Data\AuthUserData;
use App\Auth\Exception\AuthUserWithoutCompanyException;
use App\Client\Data\ClientCreateData;
use App\Client\Data\ClientListCriteria;
use App\Client\Data\ClientUpdateData;
use App\Client\Exception\ClientNotFoundException;
use App\Client\Service\ClientService;
use App\Common\Exception\AccessDeniedException;
use App\Company\Exception\CompanyReadonlyException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

readonly class ClientController extends BaseApiController
{
    public function __construct(
        private ClientService $clientService,
        private SortParameterParser $sortParameterParser,
        private ClientSortMapper $sortMapper,
        private ClientResponseMapper $responseMapper,
        private ApiResponseFactory $responseFactory,
    ) {
    }

    /**
     * @throws AuthUserWithoutCompanyException
     */
    public function listClients(#[AuthUser] AuthUserData $authUser, ClientListRequest $request): JsonResponse
    {
        $page = $this->clientService->listClients($authUser, new ClientListCriteria(
            search: $request->search,
            isActive: $request->isActive,
            sort: $this->sortMapper->mapField($this->sortParameterParser->parseField($request->sort)),
            sortDirection: $this->sortParameterParser->parseDirection($request->sort),
            page: $request->page,
            perPage: $request->perPage,
        ));

        return $this->responseFactory->page($this->responseMapper->mapClients($page->items), $page);
    }

    /**
     * @throws AuthUserWithoutCompanyException
     * @throws ClientNotFoundException
     */
    public function getClient(#[AuthUser] AuthUserData $authUser, string $clientId): JsonResponse
    {
        $client = $this->clientService->getClient($authUser, $clientId);

        return $this->responseFactory->ok($this->responseMapper->mapClient($client));
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     */
    public function createClient(#[AuthUser] AuthUserData $authUser, ClientCreateRequest $request): JsonResponse
    {
        $client = $this->clientService->createClient($authUser, new ClientCreateData(
            name: $request->name,
            contactPerson: $request->contactPerson,
            email: $request->email,
            phone: $request->phone,
            note: $request->note,
        ));

        return $this->responseFactory->ok($this->responseMapper->mapClient($client), Response::HTTP_CREATED);
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws ClientNotFoundException
     * @throws CompanyReadonlyException
     */
    public function updateClient(
        #[AuthUser] AuthUserData $authUser,
        string $clientId,
        ClientUpdateRequest $request,
    ): JsonResponse {
        $client = $this->clientService->updateClient($authUser, $clientId, new ClientUpdateData(
            name: $request->name,
            contactPerson: $request->contactPerson,
            email: $request->email,
            phone: $request->phone,
            note: $request->note,
            isActive: $request->isActive,
        ));

        return $this->responseFactory->ok($this->responseMapper->mapClient($client));
    }
}
