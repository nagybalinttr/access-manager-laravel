<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use App\Shared\Database\AlphabeticalOrder;
use App\Shared\Database\LikePattern;
use Illuminate\Pagination\LengthAwarePaginator;

class ListSecrets
{
    /**
     * The user's secrets in alphabetical order, one page at a time.
     *
     * $category is '' (all secrets), 'none' (secrets without a category)
     * or a category id. Passwords and notes are never included.
     *
     * @return LengthAwarePaginator<int, array{id: int, title: string, username: string|null, category: array{id: int, name: string}|null}>
     */
    public function handle(User $user, string $search = '', string $category = ''): LengthAwarePaginator
    {
        return Secret::query()
            ->whereBelongsTo($user)
            ->with('category:id,name')
            ->when($search !== '', fn ($query) => $query
                ->whereLike('title', LikePattern::contains($search)))
            ->when($category === 'none', fn ($query) => $query
                ->whereNull('category_id'))
            ->when(ctype_digit($category), fn ($query) => $query
                ->where('category_id', (int) $category))
            ->orderByRaw(AlphabeticalOrder::by('title'))
            ->orderBy('id')
            ->paginate($user->per_page)
            ->withQueryString()
            ->through(fn (Secret $secret) => [
                'id' => $secret->id,
                'title' => $secret->title,
                'username' => $secret->username,
                'category' => $secret->category === null ? null : [
                    'id' => $secret->category->id,
                    'name' => $secret->category->name,
                ],
            ]);
    }
}
