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
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case UserInactive = 'USER_INACTIVE';
    case EmailTaken = 'EMAIL_TAKEN';
    case ClientNotFound = 'CLIENT_NOT_FOUND';
    case UserNotFound = 'USER_NOT_FOUND';
    case CompanyDeactivated = 'COMPANY_DEACTIVATED';
    case CompanyReadonly = 'COMPANY_READONLY';
    case UserLimitReached = 'USER_LIMIT_REACHED';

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
            self::InvalidCredentials => 'The e-mail and password do not match an account.',
            self::UserInactive => 'The account is deactivated.',
            self::EmailTaken => 'The e-mail already belongs to a user.',
            self::ClientNotFound => 'No client matches the supplied id.',
            self::UserNotFound => 'No user matches the supplied id.',
            self::CompanyDeactivated => 'The company is deactivated.',
            self::CompanyReadonly => 'The company is read-only; nothing can be created or changed.',
            self::UserLimitReached => 'The company has reached its limit of active users.',
        };
    }
}
