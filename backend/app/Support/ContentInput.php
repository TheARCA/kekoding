<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentInput
{
    public const DIFFICULTIES = ['beginner', 'intermediate', 'advanced'];

    public const POSITION = ['sometimes', 'required', 'integer', 'between:1,2147483647'];

    public const SEO = [
        'seo_title' => ['nullable', 'string', 'max:255'],
        'seo_description' => ['nullable', 'string', 'max:255'],
        'og_title' => ['nullable', 'string', 'max:255'],
        'og_description' => ['nullable', 'string', 'max:255'],
        'og_image_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        'seo_noindex' => ['sometimes', 'required', 'boolean'],
    ];

    public static function fields(Request $request, Model $model, string $name, array $rules, array $scope = []): array
    {
        if (!$model->exists && $request->input('slug') === null && is_string($request->input($name))) {
            $request->merge(['slug' => Str::slug($request->input($name))]);
        }

        $unique = Rule::unique($model->getTable(), 'slug');
        if ($model->exists) {
            $unique->ignore($model);
        }
        foreach ($scope as $column => $value) {
            $unique->where($column, $value);
        }

        $presence = $model->exists ? ['sometimes', 'required'] : ['required'];

        return $request->validate([
            $name => [...$presence, 'string', 'max:255', ...($rules[$name] ?? [])],
            'slug' => [...$presence, 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $unique],
        ] + $rules);
    }

    public static function filters(Request $request, array $rules = []): array
    {
        return $request->validate([
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,50'],
        ] + $rules);
    }

    public static function searchPattern(string $query): string
    {
        return '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}
