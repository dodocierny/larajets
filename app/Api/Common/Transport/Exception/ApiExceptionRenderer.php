<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Exception;

use App\Api\Common\Transport\Enum\ApiErrorCode;
use App\Api\Common\Transport\Response\ApiResponseFactory;
use App\Auth\Exception\AuthUserWithoutCompanyException;
use App\Auth\Exception\CurrentPasswordMismatchException;
use App\Auth\Exception\InvalidCredentialsException;
use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Exception\UserInactiveException;
use App\Client\Exception\ClientNotFoundException;
use App\Common\Contract\DomainExceptionInterface;
use App\Common\Data\ViolationData;
use App\Common\Exception\AccessDeniedException;
use App\Company\Exception\CompanyDeactivatedException;
use App\Company\Exception\CompanyReadonlyException;
use App\User\Exception\UserEmailTakenException;
use App\User\Exception\UserLimitReachedException;
use App\User\Exception\UserNotFoundException;
use App\User\Exception\UserWithoutCompanyRoleException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Translation\Translator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

readonly class ApiExceptionRenderer
{
    public function __construct(
        private ApiResponseFactory $responseFactory,
        private Translator $translator,
    ) {
    }

    public function renderThrowable(\Throwable $throwable): JsonResponse
    {
        if ($throwable instanceof DomainExceptionInterface) {
            return $this->renderDomainException($throwable);
        }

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

    private function renderDomainException(DomainExceptionInterface $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof InvalidCredentialsException => $this->responseFactory->error(
                ApiErrorCode::InvalidCredentials,
                Response::HTTP_UNAUTHORIZED,
            ),
            $exception instanceof UserInactiveException => $this->responseFactory->error(
                ApiErrorCode::UserInactive,
                Response::HTTP_FORBIDDEN,
            ),
            $exception instanceof AccessDeniedException,
            $exception instanceof AuthUserWithoutCompanyException => $this->responseFactory->error(
                ApiErrorCode::Forbidden,
                Response::HTTP_FORBIDDEN,
            ),
            $exception instanceof UserNotFoundException => $this->responseFactory->error(
                ApiErrorCode::UserNotFound,
                Response::HTTP_NOT_FOUND,
            ),
            $exception instanceof CurrentPasswordMismatchException => $this->responseFactory->error(
                ApiErrorCode::ValidationFailed,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                [new ViolationData($this->translator->get('validation.current_password'), 'currentPassword')],
            ),
            $exception instanceof PasswordTooShortException => $this->responseFactory->error(
                ApiErrorCode::ValidationFailed,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                [new ViolationData($this->translator->get('validation.min.string', ['min' => $exception->minLength]))],
            ),
            $exception instanceof UserWithoutCompanyRoleException => $this->responseFactory->error(
                ApiErrorCode::ValidationFailed,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                [new ViolationData($this->translator->get('validation.min.array', ['min' => 1]))],
            ),
            $exception instanceof CompanyDeactivatedException => $this->responseFactory->error(
                ApiErrorCode::CompanyDeactivated,
                Response::HTTP_FORBIDDEN,
            ),
            $exception instanceof CompanyReadonlyException => $this->responseFactory->error(
                ApiErrorCode::CompanyReadonly,
                Response::HTTP_FORBIDDEN,
            ),
            $exception instanceof UserLimitReachedException => $this->responseFactory->error(
                ApiErrorCode::UserLimitReached,
                Response::HTTP_CONFLICT,
            ),
            $exception instanceof UserEmailTakenException => $this->responseFactory->error(
                ApiErrorCode::EmailTaken,
                Response::HTTP_CONFLICT,
            ),
            $exception instanceof ClientNotFoundException => $this->responseFactory->error(
                ApiErrorCode::ClientNotFound,
                Response::HTTP_NOT_FOUND,
            ),
            default => $this->responseFactory->error(ApiErrorCode::InternalError, Response::HTTP_INTERNAL_SERVER_ERROR),
        };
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
