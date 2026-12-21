<?php

namespace App\Modules\Secrets\Controllers;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Actions\CountSecretsByCategory;
use App\Modules\Secrets\Actions\ListCategorySecrets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON for the categories page: the secrets of the category the user
 * opens are loaded with a separate request, not as Inertia props, so they
 * never enter the browser history (D15).
 */
class CategorySecretsController
{
    public function index(Request $request, Category $category, ListCategorySecrets $listCategorySecrets): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['secrets' => $listCategorySecrets->handle($user, $category)]);
    }

    public function withoutCategory(Request $request, ListCategorySecrets $listCategorySecrets): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['secrets' => $listCategorySecrets->handle($user, null)]);
    }

    public function counts(Request $request, CountSecretsByCategory $countSecretsByCategory): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $counts = $countSecretsByCategory->handle($user);

        // An object, also when the category ids happen to be 0, 1, 2, ...
        return response()->json(['categories' => (object) $counts['categories'], 'none' => $counts['none']]);
    }
}
