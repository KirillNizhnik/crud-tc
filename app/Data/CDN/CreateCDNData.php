<?php

namespace App\Data\CDN;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

class CreateCDNData extends Data
{
    public function __construct(
        #[Required, Max(255)]
        public string $name,

        #[Required, Max(100)]
        public string $provider,

        #[Nullable, Max(255)]
        public ?string $zone_id = null,

        #[Nullable]
        public ?string $description = null,
    ) {
    }
}
