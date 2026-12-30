<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class DeleteSecrets
{
    /**
     * Deletes the user's secrets with the given ids: all of them or none.
     * If any id is not one of the user's secrets (another user's, or one
     * that does not exist), nothing is deleted.
     *
     * @param  list<int>  $ids  Distinct ids.
     * @return int The number of secrets deleted.
     *
     * @throws AuthorizationException
     */
    public function handle(User $user, array $ids): int
    {
        return DB::transaction(function () use ($user, $ids) {
            $deleted = Secret::query()->whereBelongsTo($user)->whereKey($ids)->delete();

            // Fewer rows than ids: some were not the user's. The exception
            // rolls the transaction back, so nothing is deleted.
            if ($deleted !== count($ids)) {
                throw new AuthorizationException;
            }

            return $deleted;
        });
    }
}
