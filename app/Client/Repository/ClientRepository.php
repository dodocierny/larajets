<?php

declare(strict_types=1);

namespace App\Client\Repository;

use App\Client\Data\ClientCreateData;
use App\Client\Data\ClientData;
use App\Client\Data\ClientListCriteria;
use App\Client\Data\ClientUpdateData;
use App\Client\Enum\ClientSort;
use App\Client\Model\Client;
use App\Common\Data\PageData;

class ClientRepository implements ClientRepositoryInterface
{
    public function createInCompany(string $companyId, ClientCreateData $data): ClientData
    {
        $client = new Client();
        $client->company_id = $companyId;
        $client->name = $data->name;
        $client->contact_person = $data->contactPerson;
        $client->email = $data->email;
        $client->phone = $data->phone;
        $client->note = $data->note;
        $client->is_active = true;
        $client->save();

        return $this->mapClient($client);
    }

    public function updateInCompany(string $companyId, string $id, ClientUpdateData $data): ?ClientData
    {
        $client = Client::query()->whereCompany($companyId)->whereKey($id)->first();

        if (!$client instanceof Client) {
            return null;
        }

        $client->name = $data->name;
        $client->contact_person = $data->contactPerson;
        $client->email = $data->email;
        $client->phone = $data->phone;
        $client->note = $data->note;
        $client->is_active = $data->isActive;
        $client->save();

        return $this->mapClient($client);
    }

    public function findInCompany(string $companyId, string $id): ?ClientData
    {
        $client = Client::query()->whereCompany($companyId)->whereKey($id)->first();

        return $client instanceof Client ? $this->mapClient($client) : null;
    }

    public function paginateInCompany(string $companyId, ClientListCriteria $criteria): PageData
    {
        $builder = Client::query()->whereCompany($companyId);

        if (null !== $criteria->search) {
            $builder->whereNameContains($criteria->search);
        }

        if (null !== $criteria->isActive) {
            $builder->whereActive($criteria->isActive);
        }

        $builder = match ($criteria->sort) {
            ClientSort::Name => $builder->orderByName($criteria->sortDirection),
        };

        $paginator = $builder->paginate(perPage: $criteria->perPage, page: $criteria->page);

        return new PageData(
            items: array_map($this->mapClient(...), array_values($paginator->items())),
            total: $paginator->total(),
            page: $paginator->currentPage(),
            perPage: $paginator->perPage(),
        );
    }

    private function mapClient(Client $client): ClientData
    {
        return new ClientData(
            id: $client->id,
            companyId: $client->company_id,
            name: $client->name,
            contactPerson: $client->contact_person,
            email: $client->email,
            phone: $client->phone,
            note: $client->note,
            isActive: $client->is_active,
        );
    }
}
