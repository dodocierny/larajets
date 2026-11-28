<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Enum;

enum ApiErrorCode: string
{
    case BadRequest = 'BAD_REQUEST';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case ValidationFailed = 'VALIDATION_FAILED';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case InternalError = 'INTERNAL_ERROR';

    public function message(): string
    {
        return match ($this) {
            self::BadRequest => 'The request is malformed or carries an unusable parameter.',
            self::Unauthenticated => 'The request carries no valid credentials.',
            self::Forbidden => 'The caller is not allowed to do this.',
            self::NotFound => 'No route or resource answers this request.',
            self::MethodNotAllowed => 'The route exists, but not for this HTTP method.',
            self::ValidationFailed => 'Validation failed.',
            self::TooManyRequests => 'Too many requests; try again later.',
            self::InternalError => 'An unexpected fault; the request must not be retried unchanged.',
        };
    }
}
