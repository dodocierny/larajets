<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use App\Common\Enum\Locale;

readonly class LocaleChangeRequest extends BaseApiRequest
{
    public function __construct(
        public Locale $locale,
    ) {
    }
}
