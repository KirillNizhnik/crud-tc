<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateCredentialsKey extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'credentials:key
                            {--show : Display the key instead of modifying files}
                            {--force : Force the operation to run when in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a new credentials encryption key for double-encrypting sensitive data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Generate a 32-byte (256-bit) random key
        $key = base64_encode(random_bytes(32));

        if ($this->option('show')) {
            $this->info($key);
            return Command::SUCCESS;
        }

        // Check if in production
        if ($this->laravel->environment('production') && !$this->option('force')) {
            $this->error('Application is in production. Use --force to override.');
            return Command::FAILURE;
        }

        // Check if key already exists
        if ($this->laravel['config']['app.credentials_encryption_key'] && !$this->confirm('CREDENTIALS_ENCRYPTION_KEY already exists. Overwriting will make existing encrypted credentials unreadable. Continue?')) {
            $this->warn('Key generation cancelled.');
            return Command::FAILURE;
        }

        // Update .env file
        $this->setKeyInEnvironmentFile($key);

        $this->info('Credentials encryption key set successfully.');
        $this->newLine();
        $this->warn('IMPORTANT: Back up this key securely!');
        $this->line('Key: ' . $key);

        return Command::SUCCESS;
    }

    /**
     * Set the credentials encryption key in the environment file.
     *
     * @param  string  $key
     * @return void
     */
    protected function setKeyInEnvironmentFile($key)
    {
        $envPath = $this->laravel->environmentFilePath();

        if (!file_exists($envPath)) {
            $this->error('.env file not found.');
            return;
        }

        $envContent = file_get_contents($envPath);

        // Check if key exists
        if (preg_match('/^CREDENTIALS_ENCRYPTION_KEY=/m', $envContent)) {
            // Replace existing key
            $envContent = preg_replace(
                '/^CREDENTIALS_ENCRYPTION_KEY=.*/m',
                'CREDENTIALS_ENCRYPTION_KEY=' . $key,
                $envContent
            );
        } else {
            // Add new key at the end
            $envContent .= "\nCREDENTIALS_ENCRYPTION_KEY=" . $key . "\n";
        }

        file_put_contents($envPath, $envContent);
    }
}
