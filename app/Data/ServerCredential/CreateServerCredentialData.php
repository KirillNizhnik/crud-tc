<?php

namespace App\Data\ServerCredential;

use App\Rules\OwnedByUser;
use Spatie\LaravelData\Data;

class CreateServerCredentialData extends Data
{
    public function __construct(
        public string $server_id,
        public string $type,
        public ?string $username = null,
        public ?string $password = null,
        public ?int $port = null,
        public ?string $private_key = null,
    ) {
    }

    public static function rules(): array
    {
        return [
            'server_id' => ['required', 'string', 'uuid', new OwnedByUser('servers')],
            'type' => ['required', 'string', 'in:ssh,ftp,sftp'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'private_key' => ['nullable', 'string'],
        ];
    }
}
