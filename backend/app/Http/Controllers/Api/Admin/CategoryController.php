<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Category;

class CategoryController extends TaxonomyController
{
    protected function model(): Category
    {
        return new Category;
    }
}
