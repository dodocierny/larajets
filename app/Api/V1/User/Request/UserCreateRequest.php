<?php

declare(strict_types=1);

namespace App\Api\V1\User\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use App\Auth\Service\PasswordRequirement;
use App\User\Enum\CompanyRole;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

readonly class UserCreateRequest extends BaseApiRequest
{
    /**
     * @param list<string> $companyRoles
     */
    public function __construct(
        #[Max(255)]
        public string $name,
        #[Email, Max(255)]
        public string $email,
        #[\SensitiveParameter]
        #[Min(PasswordRequirement::MIN_LENGTH), Max(255)]
        public string $password,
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
