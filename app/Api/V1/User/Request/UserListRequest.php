<?php

declare(strict_types=1);

namespace App\Api\V1\User\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use App\Api\Common\Transport\Request\QueryBooleanNormalizer;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

readonly class UserListRequest extends BaseApiRequest
{
    public const int PER_PAGE_DEFAULT = 25;
    public const int PER_PAGE_MAX = 100;

    public function __construct(
        #[Max(255)]
        public ?string $search = null,
        public ?bool $isActive = null,
        #[In(['name', '-name', 'email', '-email'])]
        public string $sort = 'name',
        #[Min(1)]
        public int $page = 1,
        #[Min(1), Max(self::PER_PAGE_MAX)]
        public int $perPage = self::PER_PAGE_DEFAULT,
    ) {
    }

    /**
     * @param array<array-key, mixed> $properties
     *
     * @return array<array-key, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return QueryBooleanNormalizer::normalize($properties, 'isActive');
    }
}
