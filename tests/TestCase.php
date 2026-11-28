<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Route;
use Illuminate\Testing\TestResponse;
use Osteel\OpenApi\Testing\Exceptions\ValidationException;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends BaseTestCase
{
    private const string API_ROUTE_PREFIX = 'api.v1.';
    private const string API_CONTRACT = __DIR__.'/../docs/api/openapi.yaml';

    private static ?ValidatorInterface $contractValidator = null;

    /**
     * Every response of a named API route must match docs/api/openapi.yaml, so an
     * undocumented endpoint, status or field fails the test that produced it.
     *
     * @param string $method
     * @param string $uri
     * @param array<array-key, mixed> $parameters
     * @param array<array-key, mixed> $cookies
     * @param array<array-key, mixed> $files
     * @param array<array-key, mixed> $server
     * @param string|null $content
     *
     * @return TestResponse<Response>
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        $route = $this->app->make('router')->current();

        if ($route instanceof Route && str_starts_with((string) $route->getName(), self::API_ROUTE_PREFIX)) {
            $path = '/'.ltrim((string) parse_url($uri, \PHP_URL_PATH), '/');

            try {
                $this->contractValidator()->validate($response->baseResponse, $path, strtolower($method));
            } catch (ValidationException $exception) {
                self::fail(\sprintf('%s %s breaks the API contract: %s', $method, $path, $exception->getMessage()));
            }
        }

        return $response;
    }

    private function contractValidator(): ValidatorInterface
    {
        return self::$contractValidator ??= ValidatorBuilder::fromYamlFile(self::API_CONTRACT)->getValidator();
    }
}
