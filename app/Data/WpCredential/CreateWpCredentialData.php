<?php

namespace App\Data\WpCredential;

use App\Rules\OwnedByUser;
use Spatie\LaravelData\Data;

class CreateWpCredentialData extends Data
{
    public function __construct(
        public string $site_id,
        public string $username,
        public string $password,
    ) {
    }

    public static function rules(): array
    {
        return [
            'site_id' => ['required', 'string', 'uuid', new OwnedByUser('sites')],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}
