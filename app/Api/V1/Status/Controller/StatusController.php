<?php

declare(strict_types=1);

namespace App\Api\V1\Status\Controller;

use App\Api\Common\Controller\BaseApiController;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Api\V1\Status\Response\StatusResponse;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\JsonResponse;

readonly class StatusController extends BaseApiController
{
    public function __construct(
        private ApiResponseFactory $responseFactory,
        #[Config('app.name')]
        private string $applicationName,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        return $this->responseFactory->ok(new StatusResponse($this->applicationName));
    }
}
