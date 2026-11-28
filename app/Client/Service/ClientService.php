<?php

declare(strict_types=1);

namespace App\Client\Service;

use App\Auth\Data\AuthUserData;
use App\Auth\Exception\AuthUserWithoutCompanyException;
use App\Auth\Service\AuthUserCompanyResolver;
use App\Client\Data\ClientCreateData;
use App\Client\Data\ClientData;
use App\Client\Data\ClientListCriteria;
use App\Client\Data\ClientUpdateData;
use App\Client\Exception\ClientNotFoundException;
use App\Client\Repository\ClientRepositoryInterface;
use App\Common\Data\PageData;
use App\Common\Exception\AccessDeniedException;
use App\Company\Exception\CompanyReadonlyException;

readonly class ClientService
{
    public function __construct(
        private ClientRepositoryInterface $repository,
        private ClientAuthorization $authorization,
        private AuthUserCompanyResolver $authUserCompanyResolver,
    ) {
    }

    /**
     * @return PageData<ClientData>
     *
     * @throws AuthUserWithoutCompanyException
     */
    public function listClients(AuthUserData $authUser, ClientListCriteria $criteria): PageData
    {
        return $this->repository->paginateInCompany($this->authUserCompanyResolver->resolveCompanyIdForRead($authUser), $criteria);
    }

    /**
     * @throws AuthUserWithoutCompanyException
     * @throws ClientNotFoundException
     */
    public function getClient(AuthUserData $authUser, string $clientId): ClientData
    {
        $companyId = $this->authUserCompanyResolver->resolveCompanyIdForRead($authUser);

        return $this->repository->findInCompany($companyId, $clientId) ?? throw new ClientNotFoundException($clientId);
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     */
    public function createClient(AuthUserData $authUser, ClientCreateData $data): ClientData
    {
        $companyId = $this->authUserCompanyResolver->resolveCompanyIdForWrite($authUser);

        if (!$this->authorization->canCreate($authUser)) {
            throw new AccessDeniedException($authUser->id, 'create a client');
        }

        return $this->repository->createInCompany($companyId, $data);
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws ClientNotFoundException
     * @throws CompanyReadonlyException
     */
    public function updateClient(AuthUserData $authUser, string $clientId, ClientUpdateData $data): ClientData
    {
        $companyId = $this->authUserCompanyResolver->resolveCompanyIdForWrite($authUser);

        if (!$this->authorization->canUpdate($authUser)) {
            throw new AccessDeniedException($authUser->id, 'update a client');
        }

        return $this->repository->updateInCompany($companyId, $clientId, $data)
            ?? throw new ClientNotFoundException($clientId);
    }
}
