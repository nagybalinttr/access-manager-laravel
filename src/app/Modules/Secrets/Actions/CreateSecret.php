<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;

class CreateSecret
{
    /**
     * @param  array{title: string, username: string|null, password: string, notes: string|null}  $fields
     */
    public function handle(User $user, array $fields, ?int $categoryId): Secret
    {
        $secret = new Secret($fields);
        $secret->user()->associate($user);
        $secret->category()->associate($categoryId);
        $secret->save();

        return $secret;
    }
}
