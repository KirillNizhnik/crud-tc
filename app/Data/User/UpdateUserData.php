<?php

namespace App\Data\User;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

class UpdateUserData extends Data
{
    public function __construct(
        #[Max(255)]
        public ?string $name = null,

        #[Email, Max(255)]
        public ?string $email = null,

        #[Min(8)]
        public ?string $password = null,
    ) {
    }
}
