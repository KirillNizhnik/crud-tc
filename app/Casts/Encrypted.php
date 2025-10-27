<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Encrypted implements CastsAttributes
{
    /**
     * Cast the given value.
     * Uses double encryption: APP_KEY + CREDENTIALS_ENCRYPTION_KEY
     * Also supports legacy single encryption for backward compatibility
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            // First layer: Decrypt with APP_KEY (Laravel's Crypt facade)
            $firstDecryption = Crypt::decryptString($value);

            // Check if this is double-encrypted (has base64 encoded format with ::)
            if ($this->isDoubleEncrypted($firstDecryption)) {
                // Second layer: Decrypt with CREDENTIALS_ENCRYPTION_KEY
                return $this->decryptWithCredentialsKey($firstDecryption);
            }

            // Legacy format - only encrypted with APP_KEY
            return $firstDecryption;
        } catch (\Exception $e) {
            \Log::error('Failed to decrypt credential', [
                'model' => get_class($model),
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Prepare the given value for storage.
     * Uses double encryption: CREDENTIALS_ENCRYPTION_KEY + APP_KEY
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            // First layer: Encrypt with CREDENTIALS_ENCRYPTION_KEY
            $firstEncryption = $this->encryptWithCredentialsKey($value);

            // Second layer: Encrypt with APP_KEY (Laravel's Crypt facade)
            return Crypt::encryptString($firstEncryption);
        } catch (\Exception $e) {
            \Log::error('Failed to encrypt credential', [
                'model' => get_class($model),
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Encrypt with credentials-specific key
     */
    private function encryptWithCredentialsKey(string $value): string
    {
        $key = config('app.credentials_encryption_key');

        if (empty($key)) {
            throw new \RuntimeException('CREDENTIALS_ENCRYPTION_KEY is not set. Run: php artisan credentials:key');
        }

        // Use AES-256-CBC encryption
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, 0, $iv);

        // Combine IV and encrypted data
        return base64_encode($iv . '::' . $encrypted);
    }

    /**
     * Decrypt with credentials-specific key
     */
    private function decryptWithCredentialsKey(string $value): string
    {
        $key = config('app.credentials_encryption_key');

        if (empty($key)) {
            throw new \RuntimeException('CREDENTIALS_ENCRYPTION_KEY is not set. Run: php artisan credentials:key');
        }

        // Decode and split IV and encrypted data
        $decoded = base64_decode($value);
        [$iv, $encrypted] = explode('::', $decoded, 2);

        // Decrypt
        $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);

        if ($decrypted === false) {
            throw new \RuntimeException('Failed to decrypt credential data');
        }

        return $decrypted;
    }

    /**
     * Check if value is double-encrypted (new format)
     * Double-encrypted values are base64 encoded with IV::encrypted pattern
     */
    private function isDoubleEncrypted(string $value): bool
    {
        // Attempt to decode base64
        $decoded = @base64_decode($value, true);

        // Check if it's valid base64 and contains the :: separator
        if ($decoded === false || !str_contains($decoded, '::')) {
            return false;
        }

        // Additional validation: check if we can split into exactly 2 parts
        $parts = explode('::', $decoded, 2);

        // IV should be exactly 16 bytes
        return count($parts) === 2 && strlen($parts[0]) === 16;
    }
}
