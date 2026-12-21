<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;

/**
 * Categories whose user no longer exists. The foreign key deletes them
 * with the user (ON DELETE CASCADE), so normally there are none; this is
 * a check in case the schema or the data was changed by hand.
 */
class PruneOrphanedCategories
{
    public function handle(bool $dryRun = false): int
    {
        $orphans = Category::query()->whereDoesntHave('user');

        return $dryRun ? $orphans->count() : $orphans->delete();
    }
}
