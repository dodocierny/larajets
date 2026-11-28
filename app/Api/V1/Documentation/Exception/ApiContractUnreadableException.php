<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Exception;

use App\Common\Contract\DomainExceptionInterface;

class ApiContractUnreadableException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $path, ?\Throwable $previous = null)
    {
        parent::__construct(\sprintf('The API contract at %s cannot be read.', $path), 0, $previous);
    }
}
