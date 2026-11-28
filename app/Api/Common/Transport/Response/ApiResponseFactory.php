<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Response;

use App\Api\Common\Transport\Enum\ApiErrorCode;
use App\Common\Data\PageData;
use App\Common\Data\ViolationData;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

readonly class ApiResponseFactory
{
    public function ok(mixed $data, int $httpStatus = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse(ApiResponse::ok($data), $httpStatus);
    }

    /**
     * @template TItem
     *
     * @param list<mixed> $items
     * @param PageData<TItem> $page
     */
    public function page(array $items, PageData $page): JsonResponse
    {
        $pagination = new ApiResponsePagination($page->page, $page->perPage, $page->total);

        return new JsonResponse(ApiResponse::ok($items, $pagination));
    }

    /**
     * @param list<ViolationData> $violations
     * @param array<string, string|list<string|null>|null> $headers
     */
    public function error(
        ApiErrorCode $code,
        int $httpStatus,
        array $violations = [],
        array $headers = [],
    ): JsonResponse {
        $error = new ApiResponseError($code, $code->message(), $violations);

        return new JsonResponse(ApiResponse::error($error), $httpStatus, $headers);
    }
}
