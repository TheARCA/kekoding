<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Models\LessonActivityProgress;
use Database\Seeders\HtmlFoundationsSeeder;
use Database\Seeders\HtmlIntroductionActivitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class GuidedLessonTest extends TestCase
{
    use RefreshDatabase;

    private function setupLesson(): array
    {
        $this->seed([HtmlFoundationsSeeder::class, HtmlIntroductionActivitySeeder::class]);
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $lesson = $course->lessons()->where('lessons.slug', 'web-dan-html')->firstOrFail();
        $user = User::factory()->create();
        $headers = $this->headers($user);
        $this->putJson('/api/v1/me/enrollments/'.$course->id, [], $headers)->assertCreated();
        return [$course, $lesson, $user, $headers];
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();
        return ['Authorization' => 'Bearer '.$user->createToken('guided-lesson-test')->plainTextToken];
    }

    public function test_kekoding_introduction_accepts_custom_titles_and_requires_real_heading_content(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        $definition = require database_path('content/html-basics/kekoding-introduction.php');
        $author = app(\App\Services\ActivityAuthoring::class);
        $saved = $author->save($lesson, $lesson->activity_revision, $definition);
        $lesson = $author->publish($saved, $saved->activity_revision);
        $complete = '/api/v1/me/enrollments/'.$course->id.'/lessons/'.$lesson->id.'/completion';
        $this->putJson($complete, [], $headers)->assertUnprocessable();
        $this->check($lesson, $headers, 'html-anatomy', ['acknowledged'=>true])->assertUnprocessable();
        foreach (['<h1></h1>', '<p>Judul saya</p>', '<h1><script>Judul palsu</script></h1>'] as $html) {
            $this->check($lesson, $headers, 'first-page-title', ['html'=>$html])->assertOk()->assertJsonPath('data.passed', false);
        }
        foreach (['<h1>Ruang Kreasi</h1>', '<h1>Made</h1>'] as $html) {
            $this->check($lesson, $headers, 'first-page-title', ['html'=>$html])->assertOk()->assertJsonPath('data.passed', true)
                ->assertJsonPath('data.progress.all_passed', false);
        }
        $this->check($lesson, $headers, 'html-anatomy', [])->assertOk()->assertJsonPath('data.passed', false);
        $this->putJson($complete, [], $headers)->assertUnprocessable();
        $this->check($lesson, $headers, 'page-body', ['html'=>'<body><h1>Idemu</h1><p>Halaman pertamaku.</p></body>'])->assertUnprocessable();
        $this->check($lesson, $headers, 'html-anatomy', ['acknowledged'=>true])->assertOk()->assertJsonPath('data.progress.all_passed', false);
        $this->putJson($complete, [], $headers)->assertUnprocessable();
        $this->check($lesson, $headers, 'html-structure', ['html'=>'<body><div><p>Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.</p></div></body>'])->assertUnprocessable();
        foreach (['<h1>Idemu</h1><p>Halaman pertamaku.</p>', '<!-- <body> --><h1>Idemu</h1><p>Halaman pertamaku.</p>'] as $html) {
            $this->check($lesson, $headers, 'page-body', ['html'=>$html])->assertOk()->assertJsonPath('data.passed', false);
        }
        $full = '<BODY><p>Aku sedang membangun halaman web pertamaku.</p></BODY>';
        $this->assertFalse(app(\App\Services\LessonActivities::class)->evaluate($lesson->activity['steps'][2], ['html'=>$full])['passed']);
        $this->check($lesson, $headers, 'page-body', ['html'=>'<body></body>', 'completed_instruction_ids'=>[0,1]])->assertOk()
            ->assertJsonPath('data.instruction_index', 0)->assertJsonPath('data.instruction_passed', true)->assertJsonPath('data.passed', false)
            ->assertJsonPath('data.progress.completed_instructions.page-body', [0]);
        $this->putJson($complete, [], $headers)->assertUnprocessable();
        $draft = app(\App\Services\ActivitySchema::class)->editable($lesson->activity);
        $draft['steps'][2]['title'] .= ' — diperbarui';
        $saved = $author->save($lesson, $lesson->activity_revision, $draft);
        $lesson = $author->publish($saved, $saved->activity_revision);
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $headers)->assertOk()->assertJsonPath('data.completed_instructions.page-body', [0]);
        foreach (['<body></body>', '<body><p>Hai</p></body>', '<p>Aku sedang membangun halaman web pertamaku.</p>', '<body><p><script>Aku sedang membangun halaman web pertamaku.</script></p></body>'] as $html) {
            $this->check($lesson, $headers, 'page-body', ['html'=>$html])->assertOk()->assertJsonPath('data.instruction_index', 1)->assertJsonPath('data.passed', false);
        }
        $public = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
        $this->getJson($public, $headers)->assertOk()->assertJsonPath('data.activity.steps.2.sequential_instructions', true)->assertJsonMissingPath('data.activity.steps.2.instruction_checks');
        $this->check($lesson, $headers, 'page-body', ['html'=>$full])->assertOk()
            ->assertJsonPath('data.progress.all_passed', false)->assertJsonCount(3, 'data.progress.completed_step_ids');
        $this->putJson($complete, [], $headers)->assertUnprocessable();
        $paragraph = '<p>Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.</p>';
        foreach (['<body><div></div>'.$paragraph.'</body>', '<body><div><section>'.$paragraph.'</section></div></body>', '<body><div><!-- '.$paragraph.' --></div></body>', '<body><div>&lt;p&gt;Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.&lt;/p&gt;</div></body>'] as $html) {
            $this->check($lesson, $headers, 'html-structure', ['html'=>$html])->assertOk()->assertJsonPath('data.passed', false);
        }
        $this->check($lesson, $headers, 'html-structure', ['html'=>'<body><div>'.$paragraph.'</div></body>'])->assertOk()
            ->assertJsonPath('data.progress.all_passed', false)->assertJsonCount(4, 'data.progress.completed_step_ids');
        $solutions = (require database_path('content/html-basics/kekoding-original.php'))['solutions'];
        foreach (array_slice($lesson->activity['steps'],4) as $step) {
            $answer = $solutions[$step['id']];
            foreach (range(1, count($step['instruction_checks'] ?? [1])) as $_) {
                $this->travel(1)->minutes(); // Simulate reading time; this integration flow exceeds the burst limit.
                $response = $this->check($lesson,$headers,$step['id'],$answer)->assertOk();
            }
            $response->assertJsonPath('data.passed',true);
        }
        $response->assertJsonPath('data.progress.all_passed',true);
        $this->putJson($complete, [], $headers)->assertOk();
        $this->putJson($complete, [], $headers)->assertOk();
        $this->assertDatabaseCount('lesson_completions', 1);
        $this->assertCount(16, $lesson->activity['steps']);
    }

    private function check($lesson, array $headers, string $step, array $answer = [])
    {
        return $this->postJson('/api/v1/me/lessons/'.$lesson->id.'/activity/check', [
            'version' => $lesson->activity['version'], 'step_id' => $step, ...$answer,
        ], $headers);
    }

    public function test_progress_requires_correct_sequential_answers_and_blocks_direct_completion(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        $base = '/api/v1/me/enrollments/'.$course->id.'/lessons/'.$lesson->id.'/completion';
        $this->putJson($base, [], $headers)->assertUnprocessable()->assertJsonValidationErrors('activity');
        $this->check($lesson, $headers, 'first-heading', ['html' => '<h1>Profil Saya</h1>'])->assertUnprocessable();
        $this->check($lesson, $headers, 'html-purpose', ['option_id' => 'colors'])->assertOk()->assertJsonPath('data.passed', false)
            ->assertJsonCount(0, 'data.progress.completed_step_ids');
        $this->check($lesson, $headers, 'html-purpose', ['option_id' => 'structure'])->assertOk()->assertJsonPath('data.passed', true);
        $this->check($lesson, $headers, 'first-heading', ['html' => '<h1>Profil Saya</h1>'])->assertOk()->assertJsonPath('data.passed', true);
        $this->check($lesson, $headers, 'first-paragraph', ['html' => '<h1>Profil Saya</h1><p>Hai</p>'])->assertOk()
            ->assertJsonPath('data.passed', false)->assertJsonPath('data.checks.0.passed', true)->assertJsonPath('data.checks.1.passed', false);
        $this->check($lesson, $headers, 'first-paragraph', ['html' => '<h1>Profil Saya</h1><p>Aku sedang belajar HTML.</p>'])->assertOk()
            ->assertJsonPath('data.progress.all_passed', true)->assertJsonCount(3, 'data.progress.completed_step_ids');
        $this->putJson($base, [], $headers)->assertOk()->assertJsonPath('data.completed_lesson_ids.0', $lesson->id);
        $this->check($lesson, $headers, 'first-paragraph', ['html' => '<h1>Profil Saya</h1><p>Aku sedang belajar HTML.</p>'])->assertOk();
        $this->assertDatabaseCount('lesson_activity_progress', 1);
    }

    public function test_progress_is_private_and_versioned_and_definition_does_not_leak_correct_answers(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        $url = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
        $this->getJson($url, $headers)->assertOk()->assertJsonPath('data.activity.version', 'html-intro-v1')
            ->assertJsonMissingPath('data.activity.steps.0.correct_option')->assertJsonMissingPath('data.activity.steps.1.rules');
        $this->check($lesson, $headers, 'html-purpose', ['option_id' => 'structure'])->assertOk();
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $headers)->assertOk()->assertJsonCount(1, 'data.completed_step_ids');
        $other = $this->headers(User::factory()->create());
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $other)->assertOk()->assertJsonCount(0, 'data.completed_step_ids');
        $this->check($lesson, $other, 'html-purpose', ['option_id' => 'structure'])->assertNotFound();
        $headers = $this->headers($user);
        $this->postJson('/api/v1/me/lessons/'.$lesson->id.'/activity/check', ['version' => 'old', 'step_id' => 'html-purpose'], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->check($lesson, $headers, 'missing', [])->assertUnprocessable();
        $activity = $lesson->activity; $activity['version'] = 'html-intro-v2'; $lesson->forceFill(['activity' => $activity])->save();
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $headers)->assertOk()->assertJsonCount(0, 'data.completed_step_ids');
    }

    public function test_html_is_parsed_without_running_scripts_and_markup_text_cannot_pass(): void
    {
        [, $lesson, , $headers] = $this->setupLesson();
        $this->check($lesson, $headers, 'html-purpose', ['option_id' => 'structure'])->assertOk();
        foreach (['<!-- <h1>Profil Saya</h1> -->', '&lt;h1&gt;Profil Saya&lt;/h1&gt;', '<template><h1>Profil Saya</h1></template>', '<script>"<h1>Profil Saya</h1>"</script>', '<h1><script>Profil Saya</script></h1>'] as $html) {
            $this->check($lesson, $headers, 'first-heading', ['html' => $html])->assertOk()->assertJsonPath('data.passed', false);
        }
        $this->check($lesson, $headers, 'first-heading', ['html' => '<H1>  Profil   Saya  </H1>'])->assertOk()->assertJsonPath('data.passed', true);
        $this->check($lesson, $headers, 'first-paragraph', ['html' => '<h1>Profil Saya</h1><p>Namaku Nara, aku belajar HTML.</p>'])->assertOk()->assertJsonPath('data.passed', true);
        $this->check($lesson, $headers, 'first-paragraph', ['html' => str_repeat('x', 20001)])->assertUnprocessable()->assertJsonValidationErrors('html');
    }

    public function test_sequential_lesson_content_visit_and_completion_are_checked_on_server(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        $next = $course->lessons()->published()->orderBy('chapters.position')->orderBy('chapters.id')->orderBy('lessons.position')->orderBy('lessons.id')->get()[1];
        $url = '/api/v1/courses/'.$course->slug.'/chapters/'.$next->chapter->slug.'/lessons/'.$next->slug;
        $this->getJson($url, $headers)->assertUnprocessable()->assertJsonValidationErrors('lesson_locked')->assertJsonMissingPath('data.content');
        $this->postJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$next->id.'/visit', [], $headers)->assertUnprocessable();
        $this->putJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$next->id.'/completion', [], $headers)->assertUnprocessable();
        $this->getJson($url, $this->headers(User::factory()->create(['role' => 'admin'])))->assertOk();
        $headers = $this->headers($user);
        $this->getJson($url, $headers)->assertUnprocessable();
        $this->check($lesson, $headers, 'html-purpose', ['option_id' => 'structure'])->assertOk();
        $this->check($lesson, $headers, 'first-heading', ['html' => '<h1>Profil Saya</h1>'])->assertOk();
        $this->check($lesson, $headers, 'first-paragraph', ['html' => '<h1>Profil Saya</h1><p>Halo, saya sedang belajar.</p>'])->assertOk();
        $this->putJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$lesson->id.'/completion', [], $headers)->assertOk();
        $this->getJson($url, $headers)->assertOk();
        $course->update(['sequential_learning' => false]);
        $this->getJson($url, $this->headers(User::factory()->create()))->assertOk();
    }

    public function test_seeder_preserves_ids_completions_and_admin_edits_on_rerun(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        $activity = $lesson->activity; $activity['steps'][0]['title'] = 'Judul editor';
        $lesson->forceFill(['activity' => $activity])->save();
        $course->update(['sequential_learning' => false]);
        $this->seed(HtmlIntroductionActivitySeeder::class);
        $this->assertSame('Judul editor', $lesson->fresh()->activity['steps'][0]['title']);
        $this->assertFalse($course->fresh()->sequential_learning);
        $this->assertSame($lesson->id, $course->lessons()->where('lessons.slug', 'web-dan-html')->value('lessons.id'));
    }

    public function test_admin_can_configure_sequential_mode_and_student_cannot(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        $this->patchJson('/api/v1/admin/courses/'.$course->id, ['sequential_learning' => false], $headers)->assertForbidden();
        $admin = $this->headers(User::factory()->create(['role' => 'admin']));
        $this->patchJson('/api/v1/admin/courses/'.$course->id, ['sequential_learning' => false], $admin)->assertOk()
            ->assertJsonPath('data.sequential_learning', false);
        $this->patchJson('/api/v1/admin/courses/'.$course->id, ['sequential_learning' => 'invalid'], $admin)->assertUnprocessable();
        $this->patchJson('/api/v1/admin/courses/'.$course->id, ['sequential_learning' => true], $admin)->assertOk()
            ->assertJsonPath('data.sequential_learning', true);
    }

    public function test_activity_routes_require_verified_active_student_session(): void
    {
        [$course, $lesson, $user, $headers] = $this->setupLesson();
        Auth::forgetGuards();
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity')->assertUnauthorized();
        $unverified = $this->headers(User::factory()->unverified()->create());
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $unverified)->assertForbidden();
        $suspended = $this->headers(User::factory()->create(['status' => 'suspended']));
        $this->check($lesson, $suspended, 'html-purpose', ['option_id' => 'structure'])->assertForbidden();
    }
}
