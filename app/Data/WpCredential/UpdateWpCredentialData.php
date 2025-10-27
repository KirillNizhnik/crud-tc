<?php

namespace App\Data\WpCredential;

use Spatie\LaravelData\Data;

class UpdateWpCredentialData extends Data
{
    public function __construct(
        public ?string $username = null,
        public ?string $password = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'username' => ['sometimes', 'string', 'max:255'],
            'password' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
