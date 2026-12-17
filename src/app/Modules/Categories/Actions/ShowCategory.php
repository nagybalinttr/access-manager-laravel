<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;

class ShowCategory
{
    /**
     * @return array{id: int, name: string}
     */
    public function handle(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
        ];
    }
}
