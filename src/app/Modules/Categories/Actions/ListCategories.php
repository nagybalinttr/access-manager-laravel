<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Shared\Database\LikePattern;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCategories
{
    public const PER_PAGE = 10;

    /**
     * @return LengthAwarePaginator<int, array{id: int, name: string}>
     */
    public function handle(User $user, string $search = ''): LengthAwarePaginator
    {
        return Category::query()
            ->whereBelongsTo($user)
            ->when($search !== '', fn ($query) => $query
                ->whereLike('name', LikePattern::contains($search)))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
            ]);
    }
}
