<?php

namespace App\Data\Site;

use App\Rules\OwnedByUser;
use Spatie\LaravelData\Data;

class CreateSiteData extends Data
{
    public function __construct(
        public string $name,
        public string $domain,
        public ?string $server_id = null,
        public ?string $cdn_id = null,
        public ?string $wp_version = null,
        public ?string $status = 'active',
        public ?string $description = null,
        public ?string $wp_username = null,
        public ?string $wp_password = null,
        public ?string $admin_url = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'unique:sites,domain'],
            'server_id' => ['nullable', 'string', 'uuid', new OwnedByUser('servers')],
            'cdn_id' => ['nullable', 'string', 'uuid', new OwnedByUser('cdns')],
            'wp_version' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'in:active,inactive,maintenance'],
            'description' => ['nullable', 'string'],
            'wp_username' => ['nullable', 'string', 'max:255'],
            'wp_password' => ['nullable', 'string', 'min:8'],
            'admin_url' => ['nullable', 'url'],
        ];
    }
}
