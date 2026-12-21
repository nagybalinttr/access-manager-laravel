<?php

namespace App\Modules\Identity\Actions;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Sessions and password reset tokens of users that no longer exist.
 * These tables have no foreign key to users (Laravel's default schema),
 * so the database does not delete them together with the user. Guest
 * sessions (user_id NULL) are not orphans.
 */
class PruneOrphanedAuthRecords
{
    /**
     * @return array{sessions: int, password_reset_tokens: int}
     */
    public function handle(bool $dryRun = false): array
    {
        $sessions = DB::table('sessions')
            ->whereNotNull('user_id')
            ->whereNotExists(fn (Builder $query) => $query->from('users')->whereColumn('users.id', 'sessions.user_id'));

        $tokens = DB::table('password_reset_tokens')
            ->whereNotExists(fn (Builder $query) => $query->from('users')->whereColumn('users.email', 'password_reset_tokens.email'));

        return [
            'sessions' => $dryRun ? $sessions->count() : $sessions->delete(),
            'password_reset_tokens' => $dryRun ? $tokens->count() : $tokens->delete(),
        ];
    }
}
