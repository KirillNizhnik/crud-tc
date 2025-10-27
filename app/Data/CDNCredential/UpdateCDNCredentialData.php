<?php

namespace App\Data\CDNCredential;

use Spatie\LaravelData\Data;

class UpdateCDNCredentialData extends Data
{
    public function __construct(
        public ?string $api_key = null,
        public ?string $api_secret = null,
        public ?array $additional_config = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'api_key' => ['sometimes', 'string', 'max:255'],
            'api_secret' => ['sometimes', 'string', 'max:255'],
            'additional_config' => ['nullable', 'array'],
        ];
    }
}
