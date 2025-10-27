<?php

namespace App\Data\CDN;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Data;

class UpdateCDNData extends Data
{
    public function __construct(
        #[Nullable, Max(255)]
        public ?string $name = null,

        #[Nullable, Max(100)]
        public ?string $provider = null,

        #[Nullable, Max(255)]
        public ?string $zone_id = null,

        #[Nullable]
        public ?string $description = null,
    ) {
    }
}
