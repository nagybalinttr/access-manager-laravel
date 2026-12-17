<?php

namespace App\Modules\Categories\Controllers;

use App\Modules\Categories\Actions\ListCategories;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController
{
    public function index(Request $request, ListCategories $listCategories): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Categories/Index', [
            'categories' => $listCategories->handle($user),
        ]);
    }
}
