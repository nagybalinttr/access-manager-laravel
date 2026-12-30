<?php

namespace App\Modules\Categories\Controllers;

use App\Modules\Categories\Actions\CreateCategory;
use App\Modules\Categories\Actions\DeleteCategories;
use App\Modules\Categories\Actions\DeleteCategory;
use App\Modules\Categories\Actions\ListCategories;
use App\Modules\Categories\Actions\ShowCategory;
use App\Modules\Categories\Actions\UpdateCategory;
use App\Modules\Categories\Models\Category;
use App\Modules\Categories\Requests\CategoryRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController
{
    public function index(Request $request, ListCategories $listCategories): Response
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $search = $request->string('search')->value();

        return Inertia::render('Categories/Index', [
            'categories' => $listCategories->handle($user, $search),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Categories/Create');
    }

    public function store(CategoryRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $createCategory->handle($user, $request->string('name')->value());

        return redirect()->route('categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category, ShowCategory $showCategory): Response
    {
        return Inertia::render('Categories/Edit', [
            'category' => $showCategory->handle($category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        $updateCategory->handle($category, $request->string('name')->value());

        return redirect()->route('categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category, DeleteCategory $deleteCategory): RedirectResponse
    {
        $deleteCategory->handle($category);

        return redirect()->route('categories.index')->with('status', 'Category deleted.');
    }

    /**
     * Deletes the categories selected on the categories page, then shows
     * the page again with the same search, from the first page. Their
     * secrets are kept without a category (D1).
     */
    public function destroyMany(Request $request, DeleteCategories $deleteCategories): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'max:'.max(User::PER_PAGE_OPTIONS)],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var list<int|string> $ids */
        $ids = $request->input('ids');

        $count = $deleteCategories->handle($user, array_map(intval(...), $ids));

        return redirect()
            ->route('categories.index', array_filter($request->only('search')))
            ->with('status', $count.' '.Str::plural('category', $count).' deleted.');
    }
}
