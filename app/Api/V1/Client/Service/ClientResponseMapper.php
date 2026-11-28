<?php

declare(strict_types=1);

namespace App\Api\V1\Client\Service;

use App\Api\V1\Client\Response\ClientResponse;
use App\Client\Data\ClientData;

readonly class ClientResponseMapper
{
    public function mapClient(ClientData $client): ClientResponse
    {
        return new ClientResponse(
            id: $client->id,
            name: $client->name,
            contactPerson: $client->contactPerson,
            email: $client->email,
            phone: $client->phone,
            note: $client->note,
            isActive: $client->isActive,
        );
    }

    /**
     * @param list<ClientData> $clients
     *
     * @return list<ClientResponse>
     */
    public function mapClients(array $clients): array
    {
        return array_map($this->mapClient(...), $clients);
    }
}
