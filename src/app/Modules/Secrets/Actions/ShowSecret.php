<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Secrets\Models\Secret;

class ShowSecret
{
    /**
     * Every field of the secret, decrypted, for its own page.
     *
     * @return array{id: int, title: string, username: string|null, password: string, notes: string|null, category: array{id: int, name: string}|null}
     */
    public function handle(Secret $secret): array
    {
        return [
            'id' => $secret->id,
            'title' => $secret->title,
            'username' => $secret->username,
            'password' => $secret->password,
            'notes' => $secret->notes,
            'category' => $secret->category === null ? null : [
                'id' => $secret->category->id,
                'name' => $secret->category->name,
            ],
        ];
    }
}
