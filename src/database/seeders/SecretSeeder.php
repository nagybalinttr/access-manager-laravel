<?php

namespace Database\Seeders;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Database\Seeder;

class SecretSeeder extends Seeder
{
    /**
     * Give every user secrets in their own categories and some without a
     * category (D1).
     */
    public function run(): void
    {
        User::all()->each(function (User $user) {
            Category::query()->whereBelongsTo($user)->get()->each(
                fn (Category $category) => Secret::factory(2)->inCategory($category)->create()
            );

            Secret::factory(5)->for($user)->create();
        });
    }
}
