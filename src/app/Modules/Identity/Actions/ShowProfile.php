<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;

class ShowProfile
{
    /**
     * @return array{name: string, email: string}
     */
    public function handle(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
