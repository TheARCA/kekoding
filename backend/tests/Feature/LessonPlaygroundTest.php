<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\HtmlFoundationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LessonPlaygroundTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_save_one_workspace_per_lesson_without_sharing_source(): void
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $lesson = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail()->lessons()->firstOrFail();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $payload = ['title' => 'Latihan HTML', 'lesson_id' => $lesson->id, 'html' => "  <h1>Hello World!</h1>\n", 'css' => 'h1 { color: red; }'];
        $id = $this->postJson('/api/v1/me/playgrounds', $payload, $this->headers($owner))->assertCreated()
            ->assertJsonPath('data.lesson_id', $lesson->id)->assertJsonPath('data.html', $payload['html'])->json('data.id');
        $payload['html'] = '<h1>Kode diperbarui</h1>';
        $this->postJson('/api/v1/me/playgrounds', $payload, $this->headers($owner))->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson('/api/v1/me/playgrounds?lesson_id='.$lesson->id, $this->headers($owner))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.html', $payload['html']);
        $this->getJson('/api/v1/me/playgrounds', $this->headers($owner))->assertOk()->assertJsonMissingPath('data.0.html');
        $this->getJson('/api/v1/me/playgrounds?lesson_id='.$lesson->id, $this->headers($other))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/me/playgrounds/'.$id, $this->headers($other))->assertNotFound();
        $this->patchJson('/api/v1/me/playgrounds/'.$id, ['css' => 'p {}'], $this->headers($other))->assertNotFound();
        $this->postJson('/api/v1/me/playgrounds', $payload, $this->headers($other))->assertCreated();
        $this->assertDatabaseCount('playgrounds', 2);
    }

    public function test_lesson_link_is_published_and_immutable_while_code_is_kept_verbatim(): void
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $lesson = $course->lessons()->firstOrFail();
        $student = User::factory()->create();
        $headers = $this->headers($student);
        $id = $this->postJson('/api/v1/me/playgrounds', ['title' => 'Latihan', 'lesson_id' => $lesson->id, 'html' => "\n <script>source only</script>\n"], $headers)
            ->assertCreated()->assertJsonPath('data.html', "\n <script>source only</script>\n")->json('data.id');
        $this->patchJson('/api/v1/me/playgrounds/'.$id, ['lesson_id' => $lesson->id + 1], $headers)->assertUnprocessable();
        $this->patchJson('/api/v1/me/playgrounds/'.$id, ['css' => null], $headers)->assertOk()->assertJsonPath('data.css', '');
        $this->postJson('/api/v1/me/playgrounds', ['title' => 'Tidak valid', 'lesson_id' => 999999], $headers)->assertNotFound();
        $course->forceFill(['status' => 'draft'])->save();
        $this->postJson('/api/v1/me/playgrounds', ['title' => 'Tidak terbit', 'lesson_id' => $lesson->id], $headers)->assertNotFound();
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();
        return ['Authorization' => 'Bearer '.$user->createToken('lesson-playground-test')->plainTextToken];
    }
}
