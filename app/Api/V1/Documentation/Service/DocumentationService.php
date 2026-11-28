<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Service;

use App\Api\V1\Documentation\Data\ApiContractData;
use App\Api\V1\Documentation\Exception\ApiContractUnreadableException;
use App\Api\V1\Documentation\Repository\ApiContractRepositoryInterface;
use App\Auth\Data\AuthUserData;
use App\Common\Exception\AccessDeniedException;

readonly class DocumentationService
{
    public function __construct(
        private ApiContractRepositoryInterface $repository,
        private DocumentationAuthorization $authorization,
    ) {
    }

    /**
     * @throws AccessDeniedException
     * @throws ApiContractUnreadableException
     */
    public function getContract(AuthUserData $authUser): ApiContractData
    {
        if (!$this->authorization->canView($authUser)) {
            throw new AccessDeniedException($authUser->id, 'view the API documentation');
        }

        return $this->repository->load();
    }
}
