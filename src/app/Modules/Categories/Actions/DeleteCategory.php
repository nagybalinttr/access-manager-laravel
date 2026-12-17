<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;

class DeleteCategory
{
    public function handle(Category $category): void
    {
        $category->delete();
    }
}
