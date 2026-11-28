<?php

declare(strict_types=1);

namespace App\Client\Repository;

use App\Client\Data\ClientCreateData;
use App\Client\Data\ClientData;
use App\Client\Data\ClientListCriteria;
use App\Client\Data\ClientUpdateData;
use App\Common\Data\PageData;
use Illuminate\Container\Attributes\Bind;

#[Bind(ClientRepository::class)]
interface ClientRepositoryInterface
{
    public function createInCompany(string $companyId, ClientCreateData $data): ClientData;

    public function updateInCompany(string $companyId, string $id, ClientUpdateData $data): ?ClientData;

    public function findInCompany(string $companyId, string $id): ?ClientData;

    /**
     * @return PageData<ClientData>
     */
    public function paginateInCompany(string $companyId, ClientListCriteria $criteria): PageData;
}
