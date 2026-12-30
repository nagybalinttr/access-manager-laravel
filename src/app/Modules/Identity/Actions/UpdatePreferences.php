<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;

class UpdatePreferences
{
    public function handle(User $user, int $perPage): void
    {
        $user->forceFill(['per_page' => $perPage])->save();
    }
}
