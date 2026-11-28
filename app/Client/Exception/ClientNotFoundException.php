<?php

declare(strict_types=1);

namespace App\Client\Exception;

use App\Common\Contract\DomainExceptionInterface;

class ClientNotFoundException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $clientId)
    {
        parent::__construct(\sprintf('Client %s does not exist in the company.', $clientId));
    }
}
