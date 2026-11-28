<?php

declare(strict_types=1);

namespace Tests\Application\Api\Common\Transport\Exception;

use App\Api\Common\Transport\Exception\ApiExceptionRenderer;
use App\Auth\Exception\PasswordTooShortException;
use App\User\Exception\UserWithoutCompanyRoleException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ApiExceptionRendererTest extends TestCase
{
    public function testUnknownRouteAnswersNotFoundEnvelope(): void
    {
        $response = $this->getJson('/api/v1/no-such-route');

        $response->assertNotFound();
        $response->assertExactJson([
            'error' => ['code' => 'NOT_FOUND', 'message' => 'No route or resource answers this request.'],
            'metadata' => ['status' => 'error'],
        ]);
    }

    public function testUnknownRouteOutsideApiAnswersTheSameEnvelopeWithoutJsonHeaders(): void
    {
        $response = $this->get('/');

        $response->assertNotFound();
        $response->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function testWrongMethodAnswersMethodNotAllowedEnvelope(): void
    {
        $response = $this->postJson('/api/v1/status');

        $response->assertMethodNotAllowed();
        $response->assertHeader('Allow');
        $response->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED');
        $response->assertJsonPath('metadata.status', 'error');
    }

    public function testValidationFailureAnswersViolationsPerField(): void
    {
        Route::post('/api/test/validation', function (): void {
            Validator::make(['name' => ''], ['name' => 'required'])->validate();
        });

        $response = $this->postJson('/api/test/validation');

        $response->assertUnprocessable();
        $response->assertExactJson([
            'error' => [
                'code' => 'VALIDATION_FAILED',
                'message' => 'Validation failed.',
                'violations' => [
                    ['field' => 'name', 'message' => 'This value is required.'],
                ],
            ],
            'metadata' => ['status' => 'error'],
        ]);
    }

    public function testAuthenticationFailureAnswersUnauthenticatedEnvelope(): void
    {
        Route::get('/api/test/authentication', function (): never {
            throw new AuthenticationException();
        });

        $response = $this->getJson('/api/test/authentication');

        $response->assertUnauthorized();
        $response->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function testUnexpectedFaultAnswersInternalErrorWithoutLeakingItsMessage(): void
    {
        Route::get('/api/test/fault', function (): never {
            throw new \RuntimeException('database password is hunter2');
        });

        $response = $this->getJson('/api/test/fault');

        $response->assertInternalServerError();
        $response->assertExactJson([
            'error' => [
                'code' => 'INTERNAL_ERROR',
                'message' => 'An unexpected fault; the request must not be retried unchanged.',
            ],
            'metadata' => ['status' => 'error'],
        ]);
    }

    public function testABrokenDomainRuleAnswersValidationFailedWithoutAField(): void
    {
        $renderer = $this->app->make(ApiExceptionRenderer::class);

        foreach ([new PasswordTooShortException(8), new UserWithoutCompanyRoleException()] as $exception) {
            $response = $renderer->renderThrowable($exception);

            self::assertSame(422, $response->getStatusCode());
            self::assertStringContainsString('"code":"VALIDATION_FAILED"', (string) $response->getContent());
        }

        self::assertStringContainsString(
            '"violations":[{"message":"Must be at least 8 characters long."}]',
            (string) $renderer->renderThrowable(new PasswordTooShortException(8))->getContent(),
        );
    }
}
