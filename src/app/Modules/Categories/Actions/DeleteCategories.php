<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class DeleteCategories
{
    /**
     * Deletes the user's categories with the given ids: all of them or none.
     * If any id is not one of the user's categories (another user's, or one
     * that does not exist), nothing is deleted. Their secrets are kept
     * without a category (D1).
     *
     * @param  list<int>  $ids  Distinct ids.
     * @return int The number of categories deleted.
     *
     * @throws AuthorizationException
     */
    public function handle(User $user, array $ids): int
    {
        return DB::transaction(function () use ($user, $ids) {
            $deleted = Category::query()->whereBelongsTo($user)->whereKey($ids)->delete();

            // Fewer rows than ids: some were not the user's. The exception
            // rolls the transaction back, so nothing is deleted.
            if ($deleted !== count($ids)) {
                throw new AuthorizationException;
            }

            return $deleted;
        });
    }
}
