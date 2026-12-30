<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Shared\Database\AlphabeticalOrder;

class ListCategoryOptions
{
    /**
     * All of the user's categories, for select boxes and filters.
     *
     * @return list<array{id: int, name: string}>
     */
    public function handle(User $user): array
    {
        return Category::query()
            ->whereBelongsTo($user)
            ->orderByRaw(AlphabeticalOrder::by('name'))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->values()
            ->all();
    }
}
