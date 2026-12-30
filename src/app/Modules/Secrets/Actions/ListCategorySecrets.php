<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use App\Shared\Database\AlphabeticalOrder;

class ListCategorySecrets
{
    /**
     * Every field of the user's secrets in one category ($category null:
     * the secrets without a category), decrypted, in alphabetical order.
     * Only for the separate request of the categories page (D15).
     *
     * @return list<array{id: int, title: string, username: string|null, password: string, notes: string|null}>
     */
    public function handle(User $user, ?Category $category): array
    {
        return Secret::query()
            ->whereBelongsTo($user)
            ->when(
                $category === null,
                fn ($query) => $query->whereNull('category_id'),
                fn ($query) => $query->whereBelongsTo($category),
            )
            ->orderByRaw(AlphabeticalOrder::by('title'))
            ->orderBy('id')
            ->get()
            ->map(fn (Secret $secret) => [
                'id' => $secret->id,
                'title' => $secret->title,
                'username' => $secret->username,
                'password' => $secret->password,
                'notes' => $secret->notes,
            ])
            ->values()
            ->all();
    }
}
