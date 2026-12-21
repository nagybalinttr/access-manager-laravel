<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Secrets\Models\Secret;

/**
 * Secrets whose user no longer exists. The foreign key deletes them with
 * the user (ON DELETE CASCADE), so normally there are none; this is a
 * check in case the schema or the data was changed by hand.
 */
class PruneOrphanedSecrets
{
    public function handle(bool $dryRun = false): int
    {
        $orphans = Secret::query()->whereDoesntHave('user');

        return $dryRun ? $orphans->count() : $orphans->delete();
    }
}
