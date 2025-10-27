<?php

namespace App\Data\ServerCredential;

use Spatie\LaravelData\Data;

class UpdateServerCredentialData extends Data
{
    public function __construct(
        public ?string $type = null,
        public ?string $username = null,
        public ?string $password = null,
        public ?int $port = null,
        public ?string $private_key = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'type' => ['sometimes', 'string', 'in:ssh,ftp,sftp'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'private_key' => ['nullable', 'string'],
        ];
    }
}
