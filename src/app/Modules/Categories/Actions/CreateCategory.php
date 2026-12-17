<?php

namespace App\Modules\Categories\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;

class CreateCategory
{
    public function handle(User $user, string $name): Category
    {
        $category = new Category(['name' => $name]);
        $category->user()->associate($user);
        $category->save();

        return $category;
    }
}
