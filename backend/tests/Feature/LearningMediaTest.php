<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class LearningMediaTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';

    public function test_media_library_validates_upload_and_manages_image_metadata_and_preview(): void
    {
        $disk = Storage::fake('learning_media');
        $admin = $this->headers();
        $png = base64_decode(self::PNG);
        $mediaId = $this->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('Ilustrasi café.png', $png),
            'label' => 'Ilustrasi', 'alt_text' => 'Ilustrasi struktur HTML',
        ], $admin)->assertCreated()->assertJsonPath('data.width', 1)->assertJsonPath('data.height', 1)
            ->assertJsonPath('data.mime_type', 'image/png')->assertJsonPath('data.size_bytes', strlen($png))
            ->assertJsonMissingPath('data.path')->assertJsonMissingPath('data.disk')->json('data.id');

        $file = MediaAsset::findOrFail($mediaId);
        $disk->assertExists($file->path);
        $this->assertNotSame($file->original_name, $file->path);
        $this->getJson('/api/v1/admin/media?type=image&q=CAf&per_page=1', $admin)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $mediaId);
        $this->getJson('/api/v1/admin/media?type=document', $admin)->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/admin/media/{$mediaId}", ['label' => 'Diagram', 'alt_text' => 'Diagram HTML', 'width' => 2], $admin)
            ->assertOk()->assertJsonPath('data.alt_text', 'Diagram HTML')->assertJsonPath('data.width', 1);

        $preview = $this->get("/api/v1/admin/media/{$mediaId}/preview", $admin)->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertStreamedContent($png);
        $this->assertStringStartsWith('inline;', $preview->headers->get('Content-Disposition'));
        $download = $this->get("/api/v1/admin/media/{$mediaId}/download", $admin)->assertOk()->assertStreamedContent($png);
        $this->assertStringStartsWith('attachment;', $download->headers->get('Content-Disposition'));
    }

    public function test_media_rejects_mismatched_extensions_unapproved_types_and_large_files(): void
    {
        $disk = Storage::fake('learning_media');
        $admin = $this->headers();
        config(['media.max_upload_kib' => 1]);

        foreach ([
            UploadedFile::fake()->createWithContent('picture.png', self::PDF),
            UploadedFile::fake()->createWithContent('notes.txt', 'Generic text'),
            UploadedFile::fake()->createWithContent('large.pdf', self::PDF.str_repeat(' ', 2048)),
        ] as $file) {
            $this->post('/api/v1/admin/media', ['file' => $file], $admin)
                ->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->post('/api/v1/admin/media', ['file' => UploadedFile::fake()->createWithContent('notes.pdf', self::PDF),
            'alt_text' => 'Only for images'], $admin)->assertUnprocessable()->assertJsonValidationErrors('alt_text');
        $this->assertDatabaseCount('media_assets', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_attachment_delivery_obeys_course_lesson_and_editor_permissions(): void
    {
        Storage::fake('learning_media');
        $admin = $this->headers();
        $lesson = $this->lesson();
        $attach = $this->post("/api/v1/admin/lessons/{$lesson->id}/attachments", [
            'file' => UploadedFile::fake()->createWithContent('materi.pdf', self::PDF), 'label' => 'Catatan',
        ], $admin)->assertCreated()->assertJsonPath('data.label', 'Catatan')->json('data');
        $url = $attach['download_url'];
        $this->assertNull($attach['preview_url']);

        Auth::forgetGuards();
        $this->getJson($url)->assertUnauthorized();
        $this->getJson($url, $this->headers('student'))->assertNotFound();
        Auth::forgetGuards();
        $this->get($url, $admin)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertStreamedContent(self::PDF);
        $this->getJson("/api/v1/attachments/{$attach['id']}/preview", $admin)->assertNotFound();
        $this->postJson("/api/v1/admin/lessons/{$lesson->id}/publish", [], $admin)->assertOk();
        Auth::forgetGuards();
        $this->getJson($url)->assertUnauthorized();
        $course = $lesson->chapter->course;
        $this->postJson("/api/v1/admin/courses/{$course->id}/publish", [], $admin)->assertOk();

        Auth::forgetGuards();
        $this->getJson($url)->assertUnauthorized();
        $student = $this->headers('student');
        $response = $this->get($url, $student)->assertOk()->assertStreamedContent(self::PDF);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->getJson('/api/v1/courses/web/chapters/mulai/lessons/dasar', $student)->assertOk()
            ->assertJsonPath('data.attachments.0.download_url', $url)->assertJsonMissingPath('data.attachments.0.path');

        Auth::forgetGuards();
        $this->postJson("/api/v1/admin/courses/{$course->id}/unpublish", [], $admin)->assertOk();
        Auth::forgetGuards();
        $this->getJson($url)->assertUnauthorized();
        $this->getJson($url, $student)->assertNotFound();
        Auth::forgetGuards();
        $this->getJson("/api/v1/admin/media/{$attach['media_id']}")->assertUnauthorized();
        $this->getJson("/api/v1/admin/media/{$attach['media_id']}", $this->headers('student'))->assertForbidden();
    }

    public function test_assets_can_be_reused_and_only_unlinked_assets_can_be_purged(): void
    {
        $disk = Storage::fake('learning_media');
        $admin = $this->headers();
        $lesson = $this->lesson();
        $another = $lesson->chapter->lessons()->create(['title' => 'Lanjutan', 'slug' => 'lanjutan']);
        $media = $this->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('bahan.pdf', self::PDF), 'label' => 'Materi umum',
        ], $admin)->assertCreated()->json('data.id');
        $path = MediaAsset::findOrFail($media)->path;

        $url = "/api/v1/admin/lessons/{$lesson->id}/attachments";
        $this->postJson($url, [], $admin)->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post($url, ['media_id' => $media, 'file' => UploadedFile::fake()->createWithContent('bahan.pdf', self::PDF)], $admin)
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $id = $this->postJson($url, ['media_id' => $media], $admin)->assertCreated()
            ->assertJsonPath('data.label', 'Materi umum')->json('data.id');
        $this->postJson($url, ['media_id' => $media], $admin)->assertOk()->assertJsonPath('data.id', $id);
        $otherId = $this->postJson("/api/v1/admin/lessons/{$another->id}/attachments", ['media_id' => $media], $admin)
            ->assertCreated()->json('data.id');
        $this->getJson($url, $admin)->assertOk()->assertJsonPath('meta.total', 1);
        $this->patchJson("/api/v1/admin/attachments/{$id}", ['label' => 'Catatan pertama'], $admin)
            ->assertOk()->assertJsonPath('data.label', 'Catatan pertama');
        $this->getJson("/api/v1/admin/media/{$media}", $admin)->assertOk()
            ->assertJsonPath('data.label', 'Materi umum')->assertJsonPath('data.attachments_count', 2);
        $this->deleteJson("/api/v1/admin/media/{$media}", [], $admin)->assertConflict();
        $this->deleteJson("/api/v1/admin/attachments/{$id}", [], $admin)->assertNoContent();
        $disk->assertExists($path);
        $this->deleteJson("/api/v1/admin/attachments/{$otherId}", [], $admin)->assertNoContent();
        $this->deleteJson("/api/v1/admin/media/{$media}", [], $admin)->assertNoContent();
        $disk->assertMissing($path);
        $this->assertDatabaseMissing('media_assets', ['id' => $media]);
    }

    public function test_failed_purge_hides_downloads_and_can_be_retried(): void
    {
        $disk = Storage::fake('learning_media');
        $admin = $this->headers();
        $media = $this->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('notes.pdf', self::PDF),
        ], $admin)->assertCreated()->json('data.id');
        $path = MediaAsset::findOrFail($media)->path;
        $failing = Mockery::mock(FilesystemAdapter::class);
        $failing->shouldReceive('delete')->once()->with($path)->andReturn(false);
        $failing->shouldReceive('exists')->once()->with($path)->andReturn(true);
        Storage::set('learning_media', $failing);

        $this->deleteJson("/api/v1/admin/media/{$media}", [], $admin)->assertServiceUnavailable();
        $this->getJson("/api/v1/admin/media/{$media}", $admin)->assertOk()->assertJsonPath('data.deletion_pending', true);
        $this->getJson("/api/v1/admin/media/{$media}/download", $admin)->assertNotFound();
        $lesson = $this->lesson();
        $this->postJson("/api/v1/admin/lessons/{$lesson->id}/attachments", ['media_id' => $media], $admin)->assertConflict();

        Storage::set('learning_media', $disk);
        $this->deleteJson("/api/v1/admin/media/{$media}", [], $admin)->assertNoContent();
        $disk->assertMissing($path);
    }

    private function lesson(): Lesson
    {
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $course = $category->courses()->create(['title' => 'Web', 'slug' => 'web', 'description' => 'Deskripsi']);
        $chapter = $course->chapters()->create(['title' => 'Mulai', 'slug' => 'mulai']);

        return $chapter->lessons()->create(['title' => 'Dasar', 'slug' => 'dasar', 'content' => 'Isi']);
    }

    private function headers(string $role = 'admin'): array
    {
        Auth::forgetGuards();
        $user = User::factory()->create(['role' => $role]);

        return ['Accept' => 'application/json', 'Authorization' => 'Bearer '.$user->createToken('media-test')->plainTextToken];
    }
}
