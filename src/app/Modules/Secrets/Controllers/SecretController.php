<?php

namespace App\Modules\Secrets\Controllers;

use App\Modules\Categories\Actions\ListCategoryOptions;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Actions\CreateSecret;
use App\Modules\Secrets\Actions\DeleteSecret;
use App\Modules\Secrets\Actions\DeleteSecrets;
use App\Modules\Secrets\Actions\ListSecrets;
use App\Modules\Secrets\Actions\ShowSecret;
use App\Modules\Secrets\Actions\UpdateSecret;
use App\Modules\Secrets\Models\Secret;
use App\Modules\Secrets\Requests\SecretRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SecretController
{
    public function index(Request $request, ListSecrets $listSecrets, ListCategoryOptions $listCategoryOptions): Response
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'regex:/^(none|[1-9][0-9]*)$/'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $search = $request->string('search')->value();
        $category = $request->string('category')->value();

        return Inertia::render('Secrets/Index', [
            'secrets' => $listSecrets->handle($user, $search, $category),
            'categories' => $listCategoryOptions->handle($user),
            'filters' => ['search' => $search, 'category' => $category],
        ]);
    }

    public function create(Request $request, ListCategoryOptions $listCategoryOptions): Response
    {
        $request->validate([
            'category' => ['nullable', 'integer', 'min:1'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $categories = $listCategoryOptions->handle($user);

        // Opened from a category on the categories page: that category is
        // selected. An unknown id (or another user's) is ignored.
        $categoryId = $request->integer('category');
        $selected = collect($categories)->contains('id', $categoryId) ? $categoryId : null;

        return Inertia::render('Secrets/Create', [
            'categories' => $categories,
            'selectedCategoryId' => $selected,
        ]);
    }

    public function store(SecretRequest $request, CreateSecret $createSecret): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $secret = $createSecret->handle($user, $request->secretFields(), $request->categoryId());

        return redirect()->route('secrets.show', $secret)->with('status', 'Secret created.');
    }

    public function show(Secret $secret, ShowSecret $showSecret): Response
    {
        return Inertia::render('Secrets/Show', [
            'secret' => $showSecret->handle($secret),
        ]);
    }

    public function edit(Request $request, Secret $secret, ShowSecret $showSecret, ListCategoryOptions $listCategoryOptions): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Secrets/Edit', [
            'secret' => $showSecret->handle($secret),
            'categories' => $listCategoryOptions->handle($user),
        ]);
    }

    public function update(SecretRequest $request, Secret $secret, UpdateSecret $updateSecret): RedirectResponse
    {
        $updateSecret->handle($secret, $request->secretFields(), $request->categoryId());

        return redirect()->route('secrets.show', $secret)->with('status', 'Secret updated.');
    }

    public function destroy(Request $request, Secret $secret, DeleteSecret $deleteSecret): RedirectResponse
    {
        $request->validate([
            'from' => ['nullable', 'in:categories'],
            'page' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $deleteSecret->handle($secret);

        // Deleted on the categories page: back to the same page and search.
        if ($request->query('from') === 'categories') {
            return redirect()
                ->route('categories.index', array_filter($request->only('page', 'search')))
                ->with('status', 'Secret deleted.');
        }

        return redirect()->route('secrets.index')->with('status', 'Secret deleted.');
    }

    /**
     * Deletes the secrets selected on the secrets list, then shows the
     * list again with the same filters, from the first page.
     */
    public function destroyMany(Request $request, DeleteSecrets $deleteSecrets): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'max:'.max(User::PER_PAGE_OPTIONS)],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'regex:/^(none|[1-9][0-9]*)$/'],
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var list<int|string> $ids */
        $ids = $request->input('ids');

        $count = $deleteSecrets->handle($user, array_map(intval(...), $ids));

        return redirect()
            ->route('secrets.index', array_filter($request->only('search', 'category')))
            ->with('status', $count.' '.Str::plural('secret', $count).' deleted.');
    }
}
