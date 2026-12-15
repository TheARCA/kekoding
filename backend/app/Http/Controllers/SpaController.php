<?php

namespace App\Http\Controllers;

use App\Enums\ReferenceType;
use App\Http\Resources\UserResource;
use App\Models\CodingChallenge;
use App\Models\Course;
use App\Models\LearningReferenceEntry;
use App\Models\Lesson;
use App\Models\Roadmap;
use App\Models\SiteSetting;
use App\Support\PageSeo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SpaController
{
    public function __invoke(Request $request): Response
    {
        $file = config('app.spa_index_path') ?: public_path('index.html');
        abort_unless(is_file($file), 503, 'Frontend belum tersedia.');
        $settings = SiteSetting::current();
        $path = '/'.$request->path();
        $path = $path === '//' ? '/' : $path;
        $status = 200;
        $public = in_array($path, ['/', '/courses', '/roadmaps', '/challenges', '/privacy', '/terms'], true);
        $title = match ($path) {
            '/' => $settings->site_name.' — Belajar pemrograman',
            '/courses' => 'Kelas | '.$settings->site_name,
            '/roadmaps' => 'Jalur belajar | '.$settings->site_name,
            '/challenges' => 'Tantangan coding | '.$settings->site_name,
            '/privacy' => 'Privasi | '.$settings->site_name,
            '/terms' => 'Ketentuan penggunaan | '.$settings->site_name,
            default => $settings->site_name,
        };
        $description = $settings->description;
        $seo = null;
        if (preg_match('~^/courses/([^/]+)$~', $path, $match)) {
            $course = Course::published()->where('slug', $match[1])->first();
            if ($course) {
                $seo = PageSeo::metadata($request, $course, $path);
                $title = $seo['title'].' | '.$settings->site_name;
                $description = $seo['description'];
                $public = true;
            } else {
                $status = 404;
            }
        } elseif ($path === '/studio' || str_starts_with($path, '/studio/')) {
            $user = Auth::guard('web')->user();
            if (! $user || $user->role !== 'admin' || $user->status !== 'active' || ! $user->hasVerifiedEmail()) {
                $status = 404;
            }
        } elseif (preg_match('~^/courses/([^/]+)/chapters/([^/]+)/lessons/([^/]+)$~', $path, $match)) {
            $exists = Lesson::published()->where('slug', $match[3])->whereHas('chapter', fn ($query) => $query
                ->where('slug', $match[2])->whereHas('course', fn ($course) => $course->published()->where('slug', $match[1])))->exists();
            if (! $exists) {
                $status = 404;
            }
        } elseif (preg_match('~^/(roadmaps|challenges|resources|cheatsheets|glossary)/([^/]+)$~', $path, $match)) {
            $entry = match ($match[1]) {
                'roadmaps' => Roadmap::published()->where('slug', $match[2])->first(),
                'challenges' => CodingChallenge::where('status', 'published')->where('slug', $match[2])->first(),
                default => LearningReferenceEntry::ofType(ReferenceType::forPath($match[1]))->published()->where('slug', $match[2])->first(),
            };
            if (! $entry) {
                $status = 404;
            } else {
                $seo = PageSeo::metadata($request, $entry, $path);
                $title = $seo['title'].' | '.$settings->site_name;
                $description = $seo['description'];
            }
        } elseif (preg_match('~^/(notes|playgrounds)/(new|[0-9]+)$|^/submissions/[0-9]+$~', $path)) {
            // Private pages are resolved by authenticated API requests in the SPA.
        } elseif (! $public && ! in_array($path, ['/login', '/register', '/verify-email', '/forgot-password', '/reset-password', '/dashboard', '/profile', '/auth/google/complete', '/auth/github/complete', '/search', '/resources', '/cheatsheets', '/glossary', '/bookmarks', '/notes', '/playgrounds', '/submissions'], true)) {
            $status = 404;
        }
        if ($status === 404) {
            $title = 'Halaman tidak ditemukan | '.$settings->site_name;
            $description = 'Halaman tidak ditemukan.';
        }
        $canonical = $settings->canonicalBase().$path;
        $robots = $status === 200 && $public && $settings->indexing_enabled ? ($seo['robots'] ?? 'index,follow') : 'noindex,nofollow';
        $escape = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $tags = '<title>'.$escape($title).'</title>';
        foreach (['description' => $description, 'robots' => $robots] as $name => $value) {
            $tags .= '<meta name="'.$name.'" content="'.$escape($value).'">';
        }
        $tags .= '<link rel="canonical" href="'.$escape($canonical).'">';
        foreach (['title' => $seo['open_graph']['title'] ?? $title, 'description' => $description, 'url' => $canonical,
            'site_name' => $settings->site_name, 'type' => 'website', 'image' => $seo['open_graph']['image'] ?? $settings->default_og_image_url] as $key => $value) {
            if ($value) {
                $tags .= '<meta property="og:'.$key.'" content="'.$escape($value).'">';
            }
        }
        // Reuse the settings already loaded for SEO and the native cookie guard.
        // This removes two browser round trips before the first page can render.
        $user = Auth::guard('web')->user();
        $bootstrap = json_encode([
            'version' => 1, 'path' => $path,
            'user' => $user && $user->status === 'active' ? (new UserResource($user))->resolve($request) : null,
            'site_settings' => [
                'site_name' => $settings->site_name, 'contact_email' => config('app.contact_email'),
                'tagline' => $settings->tagline, 'description' => $settings->description,
                'canonical_base_url' => $settings->canonical_base_url, 'canonical_url' => $settings->canonicalBase().'/',
                'default_og_image_url' => $settings->default_og_image_url, 'indexing_enabled' => $settings->indexing_enabled,
            ],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
        $tags .= '<script type="application/json" id="kekoding-bootstrap">'.$bootstrap.'</script>';
        $html = str_replace('</head>', $tags.'</head>', file_get_contents($file));

        return response($html, $status, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => $robots]);
    }
}
