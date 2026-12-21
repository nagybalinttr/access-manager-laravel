<?php

namespace App\Console\Commands;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Actions\DeleteUser;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Deletes one user, found by email address, with all their data, after a
 * confirmation that shows what will be deleted.
 */
class DeleteUserCommand extends Command
{
    protected $signature = 'users:delete
        {email : Email address of the user}
        {--force : Delete without asking for confirmation}';

    protected $description = 'Delete a user with their categories, secrets, security events, sessions, and password reset tokens';

    public function handle(DeleteUser $deleteUser): int
    {
        // Emails are stored in lowercase (Fortify lowercase_usernames).
        $email = Str::lower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->components->error("There is no user with the email address {$email}.");

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('User', "{$user->name} <{$user->email}>");
        $this->components->twoColumnDetail('Registered', (string) $user->created_at?->toDateString());
        $this->table(['', 'To delete'], [
            ['Categories', Category::query()->whereBelongsTo($user)->count()],
            ['Secrets', Secret::query()->whereBelongsTo($user)->count()],
            ['Security events', SecurityEvent::query()->whereBelongsTo($user)->count()],
            ['Sessions', DB::table('sessions')->where('user_id', $user->id)->count()],
            ['Password reset tokens', DB::table('password_reset_tokens')->where('email', $user->email)->count()],
        ]);

        if (! $this->option('force') && ! $this->confirm('Delete this user and all their data? This cannot be undone.', false)) {
            $this->components->warn('Nothing was deleted.');

            return self::FAILURE;
        }

        $deleteUser->handle($user);

        $this->components->info("User {$email} and all their data deleted.");

        return self::SUCCESS;
    }
}
