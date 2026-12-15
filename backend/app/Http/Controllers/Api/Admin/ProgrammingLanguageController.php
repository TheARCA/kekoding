<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\ProgrammingLanguage;

class ProgrammingLanguageController extends TaxonomyController
{
    protected function model(): ProgrammingLanguage
    {
        return new ProgrammingLanguage;
    }
}
