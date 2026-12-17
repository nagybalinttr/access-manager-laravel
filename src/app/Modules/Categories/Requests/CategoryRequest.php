<?php

namespace App\Modules\Categories\Requests;

use App\Modules\Categories\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /**
     * Authorization is checked by the route's `can` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Used for both creating and updating a category.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique(Category::class)
                    ->where('user_id', $this->user()?->id)
                    ->ignore($category),
            ],
        ];
    }
}
