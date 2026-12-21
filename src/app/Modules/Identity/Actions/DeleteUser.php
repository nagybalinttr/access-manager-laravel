<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Deletes a user with everything that belongs to them, in one
 * transaction. Categories, secrets, and security events are deleted by
 * the database (ON DELETE CASCADE); sessions and password reset tokens
 * have no foreign key, so they are deleted here.
 */
class DeleteUser
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $user->delete();
        });

        Log::info('User deleted from the console.', ['user_id' => $user->id]);
    }
}
