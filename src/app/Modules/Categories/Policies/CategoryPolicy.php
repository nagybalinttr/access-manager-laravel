<?php

namespace App\Modules\Categories\Policies;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;

class CategoryPolicy
{
    /**
     * Only the owner may see a category and the secrets in it.
     */
    public function view(User $user, Category $category): bool
    {
        return $category->user_id === $user->id;
    }

    /**
     * Only the owner may edit a category.
     */
    public function update(User $user, Category $category): bool
    {
        return $category->user_id === $user->id;
    }

    /**
     * Only the owner may delete a category.
     */
    public function delete(User $user, Category $category): bool
    {
        return $category->user_id === $user->id;
    }
}
