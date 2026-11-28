<?php

declare(strict_types=1);

namespace Tests\Unit\Api\Common\Transport\Response;

use App\Api\Common\Transport\Enum\ApiErrorCode;
use App\Api\Common\Transport\Response\ApiResponse;
use App\Api\Common\Transport\Response\ApiResponseError;
use App\Common\Data\ViolationData;
use PHPUnit\Framework\TestCase;

class ApiResponseTest extends TestCase
{
    public function testOkCarriesDataAndNoError(): void
    {
        $json = json_encode(ApiResponse::ok(null), \JSON_THROW_ON_ERROR);

        self::assertSame('{"data":null,"metadata":{"status":"ok"}}', $json);
    }

    public function testErrorCarriesErrorAndNoData(): void
    {
        $error = new ApiResponseError(ApiErrorCode::NotFound, 'Nothing here.');

        $json = json_encode(ApiResponse::error($error), \JSON_THROW_ON_ERROR);

        self::assertSame(
            '{"error":{"code":"NOT_FOUND","message":"Nothing here."},"metadata":{"status":"error"}}',
            $json,
        );
    }

    public function testViolationWithoutFieldOmitsTheFieldKey(): void
    {
        $error = new ApiResponseError(ApiErrorCode::ValidationFailed, 'Validation failed.', [
            new ViolationData('Name is required.', 'name'),
            new ViolationData('The request is inconsistent.'),
        ]);

        $json = json_encode($error, \JSON_THROW_ON_ERROR);

        self::assertSame(
            '{"code":"VALIDATION_FAILED","message":"Validation failed.","violations":'
            .'[{"field":"name","message":"Name is required."},{"message":"The request is inconsistent."}]}',
            $json,
        );
    }
}
