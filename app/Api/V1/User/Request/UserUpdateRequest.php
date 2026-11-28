<?php

declare(strict_types=1);

namespace App\Api\V1\User\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use App\User\Enum\CompanyRole;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\Max;

readonly class UserUpdateRequest extends BaseApiRequest
{
    /**
     * @param list<string> $companyRoles
     */
    public function __construct(
        #[Max(255)]
        public string $name,
        public bool $isActive,
        public array $companyRoles,
    ) {
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'companyRoles' => ['required', 'array', 'min:1'],
            'companyRoles.*' => ['distinct', Rule::enum(CompanyRole::class)],
        ];
    }
}
