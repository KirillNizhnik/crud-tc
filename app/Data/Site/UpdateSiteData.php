<?php

namespace App\Data\Site;

use App\Rules\OwnedByUser;
use Spatie\LaravelData\Data;

class UpdateSiteData extends Data
{
    public function __construct(
        public ?string $name = null,
        public ?string $domain = null,
        public ?string $server_id = null,
        public ?string $cdn_id = null,
        public ?string $wp_version = null,
        public ?string $status = null,
        public ?string $description = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'domain' => ['sometimes', 'string', 'max:255'],
            'server_id' => ['sometimes', 'nullable', 'string', 'uuid', new OwnedByUser('servers')],
            'cdn_id' => ['sometimes', 'nullable', 'string', 'uuid', new OwnedByUser('cdns')],
            'wp_version' => ['sometimes', 'nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'nullable', 'string', 'in:active,inactive,maintenance'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
