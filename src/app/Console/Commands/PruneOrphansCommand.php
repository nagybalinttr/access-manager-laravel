<?php

namespace App\Console\Commands;

use App\Modules\Categories\Actions\PruneOrphanedCategories;
use App\Modules\Identity\Actions\PruneOrphanedAuthRecords;
use App\Modules\Secrets\Actions\PruneOrphanedSecrets;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deletes the records of users that no longer exist. Security events of
 * unknown emails (user_id NULL, D19) are not orphans: they stay, and are
 * pruned after 90 days by the scheduler.
 */
class PruneOrphansCommand extends Command
{
    protected $signature = 'users:prune-orphans
        {--dry-run : Only count the records, delete nothing}';

    protected $description = 'Delete the categories, secrets, sessions, and password reset tokens of users that no longer exist';

    public function handle(
        PruneOrphanedAuthRecords $authRecords,
        PruneOrphanedCategories $categories,
        PruneOrphanedSecrets $secrets,
    ): int {
        $dryRun = (bool) $this->option('dry-run');

        $counts = DB::transaction(fn () => [
            // Secrets first: deleting a category would only set their category to NULL.
            'Secrets' => $secrets->handle($dryRun),
            'Categories' => $categories->handle($dryRun),
            ...array_combine(['Sessions', 'Password reset tokens'], $authRecords->handle($dryRun)),
        ]);

        $this->table(
            ['', $dryRun ? 'Would be deleted' : 'Deleted'],
            array_map(fn (string $table, int $count) => [$table, $count], array_keys($counts), $counts),
        );

        if ($dryRun) {
            $this->components->info('Dry run: nothing was deleted.');
        } else {
            $this->components->info(array_sum($counts).' orphaned record(s) deleted.');
        }

        return self::SUCCESS;
    }
}
