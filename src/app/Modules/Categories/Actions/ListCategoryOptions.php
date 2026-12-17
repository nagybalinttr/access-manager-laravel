<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;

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
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->values()
            ->all();
    }
}
