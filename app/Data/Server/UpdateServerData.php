<?php

namespace App\Data\Server;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Ip;
use Spatie\LaravelData\Data;

class UpdateServerData extends Data
{
    public function __construct(
        #[Nullable, Max(255)]
        public ?string $name = null,

        #[Nullable, Ip]
        public ?string $ip_address = null,

        #[Nullable, Max(255)]
        public ?string $hostname = null,

        #[Nullable]
        public ?string $description = null,
    ) {
    }
}
