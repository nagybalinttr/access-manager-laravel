<?php

namespace Database\Seeders;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::all()->each(
            fn (User $user) => Category::factory(25)->for($user)->create()
        );
    }
}
