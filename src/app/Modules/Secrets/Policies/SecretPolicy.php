<?php

namespace App\Modules\Secrets\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;

class SecretPolicy
{
    /**
     * Only the owner may see a secret.
     */
    public function view(User $user, Secret $secret): bool
    {
        return $secret->user_id === $user->id;
    }

    /**
     * Only the owner may edit a secret.
     */
    public function update(User $user, Secret $secret): bool
    {
        return $secret->user_id === $user->id;
    }

    /**
     * Only the owner may delete a secret.
     */
    public function delete(User $user, Secret $secret): bool
    {
        return $secret->user_id === $user->id;
    }
}
