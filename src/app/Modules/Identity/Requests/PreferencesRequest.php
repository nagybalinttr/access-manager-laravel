<?php

namespace App\Modules\Identity\Requests;

use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreferencesRequest extends FormRequest
{
    /**
     * Users change only their own preferences; the route requires a login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['required', 'integer', Rule::in(User::PER_PAGE_OPTIONS)],
        ];
    }
}
