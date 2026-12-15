<?php

namespace App\Http\Controllers\Api;

use App\Models\SiteSetting;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteSettingsController
{
    public function show(): JsonResponse
    {
        return $this->response(SiteSetting::current());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'site_name' => ['sometimes', 'required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'canonical_base_url' => ['nullable', 'string', 'max:512', 'url:http,https'],
            'default_og_image_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'indexing_enabled' => ['sometimes', 'required', 'boolean'],
        ]);

        if (isset($data['canonical_base_url'])) {
            $parts = parse_url($data['canonical_base_url']);
            if (!$parts || empty($parts['host']) || !in_array($parts['path'] ?? '', ['', '/'], true)
                || array_intersect(['query', 'fragment', 'user', 'pass'], array_keys($parts)) !== []) {
                throw ValidationException::withMessages(['canonical_base_url' => ['Gunakan origin HTTP(S) tanpa path, query, fragmen, atau kredensial.']]);
            }
            $data['canonical_base_url'] = rtrim($data['canonical_base_url'], '/');
        }

        $settings = ContentWrite::transaction(function () use ($data) {
            DB::table('site_settings')->insertOrIgnore(['id' => 1, ...SiteSetting::DEFAULTS, 'created_at' => now(), 'updated_at' => now()]);
            $settings = SiteSetting::lockForUpdate()->findOrFail(1);
            $settings->update($data);

            return $settings;
        });

        return $this->response($settings);
    }

    private function response(SiteSetting $settings): JsonResponse
    {
        return response()->json(['data' => [
            'site_name' => $settings->site_name,
            'contact_email' => config('app.contact_email'),
            'tagline' => $settings->tagline,
            'description' => $settings->description,
            'canonical_base_url' => $settings->canonical_base_url,
            'canonical_url' => $settings->canonicalBase().'/',
            'default_og_image_url' => $settings->default_og_image_url,
            'indexing_enabled' => $settings->indexing_enabled,
        ]]);
    }
}
