<?php

namespace App\Modules\Secrets\Console;

use App\Modules\Secrets\Actions\ReencryptSecrets;
use Illuminate\Console\Command;

class ReencryptSecretsCommand extends Command
{
    protected $signature = 'secrets:reencrypt';

    protected $description = 'Encrypt the secrets that use a previous key (SECRETS_PREVIOUS_KEYS) with the current SECRETS_KEY';

    public function handle(ReencryptSecrets $reencrypt): int
    {
        $count = $reencrypt->handle();

        $this->components->info("{$count} secret(s) re-encrypted with the current key.");

        return self::SUCCESS;
    }
}
