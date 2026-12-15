<?php

namespace Tests\Feature;

use App\Models\Roadmap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_pages_reload_without_false_404_and_private_pages_remain_noindex(): void
    {
        config(['app.spa_index_path' => __DIR__.'/../Fixtures/spa-shell.html']);
        foreach (['/roadmaps', '/challenges', '/resources', '/cheatsheets', '/glossary', '/search', '/bookmarks', '/notes', '/notes/new', '/notes/5', '/playgrounds', '/playgrounds/new', '/playgrounds/5', '/submissions', '/submissions/5'] as $path) {
            $response = $this->get($path)->assertOk();
            if (! in_array($path, ['/roadmaps', '/challenges'])) {
                $response->assertSee('noindex,nofollow', false);
            }
        }
        Roadmap::forceCreate(['title' => 'Belajar web', 'slug' => 'belajar-web', 'status' => 'published', 'published_at' => now()]);
        $this->get('/roadmaps/belajar-web')->assertOk();
        $this->get('/roadmaps/not-found')->assertNotFound();
        $this->get('/notes/not-a-route')->assertNotFound();
    }
}
