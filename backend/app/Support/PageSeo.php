<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageSeo
{
    public static function settings(Request $request): SiteSetting
    {
        if (!$request->attributes->has(SiteSetting::class)) {
            $request->attributes->set(SiteSetting::class, SiteSetting::current());
        }

        return $request->attributes->get(SiteSetting::class);
    }

    public static function metadata(Request $request, Model $entry, string $path, ?string $fallbackDescription = null, bool $visible = true): array
    {
        $settings = self::settings($request);
        $title = $entry->seo_title ?? $entry->title;
        $description = $entry->seo_description ?? $fallbackDescription ?? Str::limit(Str::squish((string) $entry->description), 160, '');
        $canonical = $settings->canonicalBase().$path;

        return [
            'title' => $title,
            'description' => $description,
            'canonical_path' => $path,
            'canonical_url' => $canonical,
            'robots' => $visible && $entry->status === 'published' && !$entry->seo_noindex && $settings->indexing_enabled
                ? 'index,follow' : 'noindex,follow',
            'open_graph' => [
                'title' => $entry->og_title ?? $title,
                'description' => $entry->og_description ?? $description,
                'url' => $canonical,
                'type' => 'article',
                'site_name' => $settings->site_name,
                'image' => $entry->og_image_url ?? $settings->default_og_image_url,
            ],
        ];
    }
}
