<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Exception;

use App\Api\Common\Transport\Enum\ApiErrorCode;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Common\Data\ViolationData;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

readonly class ApiExceptionRenderer
{
    public function __construct(
        private ApiResponseFactory $responseFactory,
    ) {
    }

    public function renderThrowable(\Throwable $throwable): JsonResponse
    {
        if ($throwable instanceof ValidationException) {
            return $this->responseFactory->error(
                ApiErrorCode::ValidationFailed,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $this->mapViolations($throwable),
            );
        }

        if ($throwable instanceof AuthenticationException) {
            return $this->responseFactory->error(ApiErrorCode::Unauthenticated, Response::HTTP_UNAUTHORIZED);
        }

        if ($throwable instanceof HttpExceptionInterface) {
            return $this->responseFactory->error(
                $this->resolveErrorCode($throwable->getStatusCode()),
                $throwable->getStatusCode(),
                headers: $throwable->getHeaders(),
            );
        }

        return $this->responseFactory->error(ApiErrorCode::InternalError, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    private function resolveErrorCode(int $httpStatus): ApiErrorCode
    {
        return match (true) {
            Response::HTTP_UNAUTHORIZED === $httpStatus => ApiErrorCode::Unauthenticated,
            Response::HTTP_FORBIDDEN === $httpStatus => ApiErrorCode::Forbidden,
            Response::HTTP_NOT_FOUND === $httpStatus => ApiErrorCode::NotFound,
            Response::HTTP_METHOD_NOT_ALLOWED === $httpStatus => ApiErrorCode::MethodNotAllowed,
            Response::HTTP_UNPROCESSABLE_ENTITY === $httpStatus => ApiErrorCode::ValidationFailed,
            Response::HTTP_TOO_MANY_REQUESTS === $httpStatus => ApiErrorCode::TooManyRequests,
            $httpStatus >= Response::HTTP_INTERNAL_SERVER_ERROR => ApiErrorCode::InternalError,
            default => ApiErrorCode::BadRequest,
        };
    }

    /**
     * @return list<ViolationData>
     */
    private function mapViolations(ValidationException $exception): array
    {
        $violations = [];
        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $violations[] = new ViolationData($message, (string) $field);
            }
        }

        return $violations;
    }
}
