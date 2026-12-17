<?php

namespace Database\Factories;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Secret>
 */
#[UseModel(Secret::class)]
class SecretFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'title' => ucfirst(fake()->words(2, true)),
            'username' => fake()->userName(),
            'password' => fake()->password(12, 20),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Put the secret into a category, owned by the category's user.
     */
    public function inCategory(Category $category): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $category->user_id,
            'category_id' => $category->id,
        ]);
    }
}
