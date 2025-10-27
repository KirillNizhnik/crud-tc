<?php

namespace App\Data\CDNCredential;

use App\Rules\OwnedByUser;
use Spatie\LaravelData\Data;

class CreateCDNCredentialData extends Data
{
    public function __construct(
        public string $cdn_id,
        public string $api_key,
        public string $api_secret,
        public ?array $additional_config = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'cdn_id' => ['required', 'string', 'uuid', new OwnedByUser('cdns')],
            'api_key' => ['required', 'string', 'max:255'],
            'api_secret' => ['required', 'string', 'max:255'],
            'additional_config' => ['nullable', 'array'],
        ];
    }
}
