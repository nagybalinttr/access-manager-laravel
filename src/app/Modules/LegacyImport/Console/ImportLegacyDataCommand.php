<?php

namespace App\Modules\LegacyImport\Console;

use App\Modules\LegacyImport\Actions\ImportLegacyData;
use App\Modules\LegacyImport\Actions\PlanLegacyImport;
use App\Modules\LegacyImport\Actions\ReadLegacyData;
use App\Modules\LegacyImport\Data\ImportPlan;
use App\Modules\LegacyImport\Data\LegacyData;
use App\Modules\LegacyImport\Exceptions\LegacyDataException;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;

/**
 * Imports the legacy data (Phase 6, D21). Prints counts and problems by
 * legacy id only: never a decrypted value.
 */
class ImportLegacyDataCommand extends Command
{
    protected $signature = 'legacy:import
        {--dry-run : Check the legacy data and show the report without writing anything}
        {--email=* : Email address of a legacy user who has none, as username:address}';

    protected $description = 'Import the users, categories, and secrets of the legacy application into an empty database';

    public function handle(ReadLegacyData $read, ImportLegacyData $import): int
    {
        $emails = $this->emails();

        if ($emails === null) {
            return self::FAILURE;
        }

        try {
            $data = $read->handle();
        } catch (QueryException) {
            $this->components->error('The legacy database cannot be read. Put the dump into legacy/ and start it: docker compose --profile legacy up -d legacy-db');

            return self::FAILURE;
        }

        // Resolved here, not injected: a missing or invalid LEGACY_SECRET_KEY
        // fails when the decrypter is built, with a message for the user.
        try {
            $plan = app(PlanLegacyImport::class)->handle($data, $emails);
        } catch (LegacyDataException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->report($data, $plan);

        $targetIsEmpty = $import->targetIsEmpty();

        if (! $targetIsEmpty) {
            $this->components->error('The database is not empty: legacy data is only imported into an empty database.');
        }

        if ($plan->hasErrors() || ! $targetIsEmpty) {
            $this->components->error('Nothing was imported. Fix the errors above and run the command again.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->components->info('Dry run: nothing was written. Run without --dry-run to import.');

            return self::SUCCESS;
        }

        $counts = $import->handle($plan);

        $this->components->info("Imported {$counts['users']} user(s), {$counts['categories']} category(ies), and {$counts['secrets']} secret(s).");
        $this->components->bulletList([
            'The users have no usable password: each of them sets one with "Forgot your password?".',
            'Remove LEGACY_SECRET_KEY from src/.env, stop legacy-db, and delete the dump in legacy/.',
        ]);

        return self::SUCCESS;
    }

    /**
     * The --email options by legacy username, or null after an error.
     *
     * @return array<string, string>|null
     */
    private function emails(): ?array
    {
        $emails = [];

        foreach ((array) $this->option('email') as $option) {
            $parts = explode(':', (string) $option, 2);

            if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') {
                $this->components->error('--email must look like username:address.');

                return null;
            }

            [$username, $email] = array_map(trim(...), $parts);

            if (isset($emails[$username])) {
                $this->components->error("--email is given twice for \"{$username}\".");

                return null;
            }

            $emails[$username] = $email;
        }

        return $emails;
    }

    private function report(LegacyData $data, ImportPlan $plan): void
    {
        $this->table(['', 'In the legacy database', 'To import'], [
            ['Users', count($data->users), count($plan->users)],
            ['Categories', count($data->categories), count($plan->categories)],
            ['Secrets', count($data->secrets), count($plan->secrets)],
        ]);

        if ($plan->warnings !== []) {
            $this->components->warn(count($plan->warnings).' warning(s): rows left out or imported with a change.');
            $this->lines($plan->warnings);
        }

        if ($plan->errors !== []) {
            $this->components->error(count($plan->errors).' error(s):');
            $this->lines($plan->errors);
        }
    }

    /**
     * One line per message, not wrapped: easy to copy and search.
     *
     * @param  list<string>  $messages
     */
    private function lines(array $messages): void
    {
        foreach ($messages as $message) {
            $this->line("  - {$message}");
        }

        $this->newLine();
    }
}
