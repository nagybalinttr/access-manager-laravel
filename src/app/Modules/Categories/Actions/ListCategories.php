<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Shared\Database\AlphabeticalOrder;
use App\Shared\Database\LikePattern;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCategories
{
    /**
     * @return LengthAwarePaginator<int, array{id: int, name: string}>
     */
    public function handle(User $user, string $search = ''): LengthAwarePaginator
    {
        return Category::query()
            ->whereBelongsTo($user)
            ->when($search !== '', fn ($query) => $query
                ->whereLike('name', LikePattern::contains($search)))
            ->orderByRaw(AlphabeticalOrder::by('name'))
            ->orderBy('id')
            ->paginate($user->per_page)
            ->withQueryString()
            ->through(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
            ]);
    }
}
