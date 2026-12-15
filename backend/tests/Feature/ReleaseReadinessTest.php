<?php

namespace Tests\Feature;

use App\Models\AiDraft;
use App\Models\Category;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\CompletesOtpLogin;

    private function lesson(): Lesson
    {
        $course = Category::create(['name' => 'Web', 'slug' => 'web'])->courses()->create(['title' => '<Web>', 'slug' => 'web', 'description' => 'Belajar HTML']);
        $course->forceFill(['status' => 'published'])->save();
        return $course->chapters()->create(['title' => 'Dasar', 'slug' => 'dasar'])->lessons()->create(['title' => 'Awal', 'slug' => 'awal']);
    }

    public function test_approved_ai_import_is_idempotent_and_never_publishes_content(): void
    {
        $lesson = $this->lesson();
        $admin = User::factory()->create(['role' => 'admin']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];
        $draft = AiDraft::create(['created_by' => $admin->id, 'task' => 'lesson', 'target_type' => 'chapter', 'target_id' => $lesson->chapter_id,
            'content' => ['title' => 'Materi AI', 'summary' => 'Ringkas', 'content' => '# Materi']]);
        $path = '/api/v1/admin/ai/drafts/'.$draft->id;
        $this->postJson($path.'/apply', [], $headers)->assertConflict();
        $this->postJson($path.'/review', ['status' => 'approved'], $headers)->assertOk();
        $id = $this->postJson($path.'/apply', [], $headers)->assertOk()->assertJsonPath('data.applied_type', 'lesson')->json('data.applied_id');
        $this->postJson($path.'/apply', [], $headers)->assertOk()->assertJsonPath('data.applied_id', $id);
        $this->assertDatabaseCount('lessons', 2);
        $this->assertDatabaseHas('lessons', ['id' => $id, 'status' => 'draft']);
        Auth::forgetGuards();
        $student = User::factory()->create();
        $this->postJson($path.'/apply', [], ['Authorization' => 'Bearer '.$student->createToken('test')->plainTextToken])->assertForbidden();
    }

    public function test_quiz_ai_import_preserves_answer_keys_and_stays_draft(): void
    {
        $lesson = $this->lesson();
        $admin = User::factory()->create(['role'=>'admin']);
        $draft = AiDraft::create(['created_by'=>$admin->id,'task'=>'quiz','target_type'=>'lesson','target_id'=>$lesson->id,'content'=>[
            'title'=>'Evaluasi','description'=>'HTML','pass_percentage'=>80,'questions'=>[
                ['prompt'=>'Fungsi HTML?','points'=>2,'explanation'=>'Struktur halaman','options'=>[
                    ['text'=>'Struktur','is_correct'=>true],['text'=>'Warna','is_correct'=>false],
                ]],
            ],
        ]]);
        $draft->forceFill(['status'=>'approved'])->save();
        $headers=['Authorization'=>'Bearer '.$admin->createToken('test')->plainTextToken];
        $path='/api/v1/admin/ai/drafts/'.$draft->id.'/apply';
        $id=$this->postJson($path,[],$headers)->assertOk()->assertJsonPath('data.applied_type','quiz')->json('data.applied_id');
        $this->postJson($path,[],$headers)->assertOk()->assertJsonPath('data.applied_id',$id);
        $this->assertDatabaseCount('quizzes',1);
        $this->assertDatabaseHas('quizzes',['id'=>$id,'status'=>'draft','pass_percentage'=>80]);
        $this->assertDatabaseHas('quiz_options',['text'=>'Struktur','is_correct'=>true]);
    }

    public function test_snapshot_roundtrip_keeps_content_and_excludes_accounts(): void
    {
        $lesson=$this->lesson();
        User::factory()->create(['email'=>'private-person@example.test']);
        $file=tempnam(sys_get_temp_dir(),'kekoding-test-');
        unlink($file);
        try {
            $this->artisan('app:content-snapshot',['file'=>$file])->assertExitCode(0);
            $body=file_get_contents($file);
            $this->assertStringNotContainsString('private-person@example.test',$body);
            foreach(array_reverse(\App\Console\Commands\ContentSnapshot::TABLES) as $table) \Illuminate\Support\Facades\DB::table($table)->delete();
            $this->artisan('app:content-snapshot',['file'=>$file,'--import'=>true])->assertExitCode(0);
            $this->assertDatabaseHas('lessons',['id'=>$lesson->id,'slug'=>'awal']);
            $this->assertDatabaseCount('users',1);
        } finally {if(is_file($file))unlink($file);}
    }

    public function test_retried_upload_creates_one_private_file(): void
    {
        $disk = Storage::fake('learning_media');
        $user = User::factory()->create(['role' => 'admin']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'Accept' => 'application/json'];
        $input = fn () => ['upload_id' => 'f181611e-916e-449f-a216-e67bab15b5e7', 'file' => UploadedFile::fake()->createWithContent('note.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n")];
        $id = $this->post('/api/v1/admin/media', $input(), $headers)->assertCreated()->json('data.id');
        $this->post('/api/v1/admin/media', $input(), $headers)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('media_assets', 1);
        $this->assertCount(1, $disk->allFiles());
    }

    public function test_initial_html_has_escaped_seo_and_private_or_missing_routes_are_noindex(): void
    {
        $this->lesson();
        config(['app.spa_index_path' => __DIR__.'/../Fixtures/spa-shell.html', 'app.frontend_url' => 'https://kekoding.example']);
        $this->get('/courses/web')->assertOk()->assertSee('&lt;Web&gt;', false)->assertSee('name="description"', false)->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/courses/unknown')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
        $this->get('/studio')->assertNotFound()->assertDontSee('administrator');
        $this->get('/unknown')->assertNotFound();
        $this->get('/profile')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex,nofollow');
        $this->get('/api/v1/unknown')->assertNotFound()->assertJsonPath('message', 'Data atau endpoint tidak tersedia.');
    }

    public function test_web_login_issues_no_pat_and_authenticates_with_native_guard(): void
    {
        $user = User::factory()->create(['password' => 'ExamplePass12345']);
        $this->withSession([])->loginThroughOtp( ['email' => $user->email, 'password' => 'ExamplePass12345'], [
            'Origin' => 'http://localhost:5173', 'X-Kekoding-Client' => 'web',
        ])->assertOk()->assertJsonPath('data.token_type', 'Session')->assertJsonMissingPath('data.token');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/auth/logout', [], ['Origin' => 'http://localhost:5173', 'X-Kekoding-Client'=>'web'])->assertNoContent();
        $this->assertGuest('web');
    }
}
