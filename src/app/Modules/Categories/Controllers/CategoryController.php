<?php

namespace App\Modules\Categories\Controllers;

use App\Modules\Categories\Actions\ListCategories;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController
{
    public function index(ListCategories $listCategories): Response
    {
        return Inertia::render('Categories/Index', [
            'categories' => $listCategories->handle(),
        ]);
    }
}
