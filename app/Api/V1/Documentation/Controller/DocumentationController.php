<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Controller;

use App\Api\Common\Controller\BaseApiController;
use App\Api\Common\Security\Attribute\AuthUser;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Api\V1\Documentation\Exception\ApiContractUnreadableException;
use App\Api\V1\Documentation\Service\DocumentationService;
use App\Auth\Data\AuthUserData;
use App\Common\Exception\AccessDeniedException;
use Illuminate\Http\JsonResponse;

readonly class DocumentationController extends BaseApiController
{
    public function __construct(
        private DocumentationService $documentationService,
        private ApiResponseFactory $responseFactory,
    ) {
    }

    /**
     * @throws AccessDeniedException
     * @throws ApiContractUnreadableException
     */
    public function getContract(#[AuthUser] AuthUserData $authUser): JsonResponse
    {
        return $this->responseFactory->ok($this->documentationService->getContract($authUser)->document);
    }
}
