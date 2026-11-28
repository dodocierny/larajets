<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Repository;

use App\Api\V1\Documentation\Data\ApiContractData;
use App\Api\V1\Documentation\Exception\ApiContractUnreadableException;
use Illuminate\Contracts\Foundation\Application;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class ApiContractRepository implements ApiContractRepositoryInterface
{
    private const string CONTRACT_PATH = 'docs/api/openapi.yaml';

    public function __construct(
        private readonly Application $application,
    ) {
    }

    public function load(): ApiContractData
    {
        $path = $this->application->basePath(self::CONTRACT_PATH);

        try {
            $document = Yaml::parseFile($path);
        } catch (ParseException $exception) {
            throw new ApiContractUnreadableException($path, $exception);
        }

        if (!\is_array($document)) {
            throw new ApiContractUnreadableException($path);
        }

        return new ApiContractData($document);
    }
}
