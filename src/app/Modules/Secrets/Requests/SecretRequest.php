<?php

namespace App\Modules\Secrets\Requests;

use App\Modules\Categories\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SecretRequest extends FormRequest
{
    /**
     * Authorization is checked by the route's `can` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Used for both creating and updating a secret.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists(Category::class, 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }

    /**
     * The validated secret fields, without the owner and the category.
     *
     * @return array{title: string, username: string|null, password: string, notes: string|null}
     */
    public function secretFields(): array
    {
        return [
            'title' => $this->string('title')->value(),
            'username' => $this->filled('username') ? $this->string('username')->value() : null,
            'password' => $this->string('password')->value(),
            'notes' => $this->filled('notes') ? $this->string('notes')->value() : null,
        ];
    }

    /**
     * The validated category id, or null for a secret without a category.
     */
    public function categoryId(): ?int
    {
        return $this->filled('category_id') ? $this->integer('category_id') : null;
    }
}
