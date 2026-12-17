<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;

class UpdateCategory
{
    public function handle(Category $category, string $name): Category
    {
        $category->update(['name' => $name]);

        return $category;
    }
}
