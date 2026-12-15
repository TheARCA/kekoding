<?php

use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/github/callback', [\App\Http\Controllers\Api\GithubAuthController::class, 'callback'])
    ->middleware('throttle:github-callback')->name('github.callback');

Route::get('/auth/google/callback', [\App\Http\Controllers\Api\GoogleAuthController::class, 'callback'])
    ->middleware('throttle:google-callback')->name('google.callback');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/sitemap-{page}.xml', SitemapController::class)->whereNumber('page')->name('sitemap.page');

Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /api/\nSitemap: ".\App\Models\SiteSetting::current()->canonicalBase()."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']));
Route::get('/{path?}', \App\Http\Controllers\SpaController::class)->where('path', '(?!api(?:/|$)|sanctum(?:/|$)|assets(?:/|$)|fonts(?:/|$)).*');
