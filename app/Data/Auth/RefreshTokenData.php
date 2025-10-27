<?php

namespace App\Data\Auth;

use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

class RefreshTokenData extends Data
{
    public function __construct(
        #[Required]
        public string $refresh_token,
    ) {
    }
}
