<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\HtmlFoundationsSeeder;
use Database\Seeders\HtmlInteractiveCourseSeeder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class InteractiveHtmlCourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sixteen_lessons_have_distinct_activities_and_can_be_completed_in_order(): void
    {
        $this->seed([HtmlFoundationsSeeder::class, HtmlInteractiveCourseSeeder::class]);
        RateLimiter::for('lesson-checks', fn () => Limit::perMinute(1000)->by('course-test'));
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $definitions = require database_path('content/html-basics/interactive-course.php');
        $user = User::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$user->createToken('interactive-course-test')->plainTextToken];
        $this->assertSame('Pengenalan HTML', $course->title);
        $this->assertTrue($course->sequential_learning);
        $this->assertCount(16, $definitions);
        $this->putJson('/api/v1/me/enrollments/'.$course->id, [], $headers)->assertCreated();
        $lessons = $course->lessons()->published()->orderBy('chapters.position')->orderBy('chapters.id')->orderBy('lessons.position')->orderBy('lessons.id')->get();
        foreach ($lessons as $lesson) {
            $definition = $definitions[$lesson->slug];
            $url = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
            $this->getJson($url, $headers)->assertOk()->assertJsonCount(3, 'data.activity.steps')
                ->assertJsonMissingPath('data.activity.steps.0.correct_option')->assertJsonMissingPath('data.activity.steps.1.rules')
                ->assertJsonMissingPath('data.activity._solution');
            $this->assertNull($lesson->activity['_solution'] ?? null);
            foreach ($definition['steps'] as $index => $step) {
                $input = ['version' => $definition['version'], 'step_id' => $step['id']];
                $endpoint = '/api/v1/me/lessons/'.$lesson->id.'/activity/check';
                if ($step['type'] === 'choice') {
                    $input['option_id'] = $step['correct_option'];
                } else {
                    if ($index === 1) {
                        $this->postJson($endpoint, [...$input, 'html' => $definition['starter_html']], $headers)
                            ->assertOk()->assertJsonPath('data.passed', false);
                    }
                    $input['html'] = $definition['_solution'];
                }
                $this->postJson($endpoint, $input, $headers)->assertOk()->assertJsonPath('data.passed', true);
            }
            $this->putJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$lesson->id.'/completion', [], $headers)->assertOk();
        }
        $this->getJson('/api/v1/me/enrollments/'.$course->id, $headers)->assertOk()
            ->assertJsonPath('data.progress.percentage', 100)->assertJsonCount(16, 'data.completed_lesson_ids');
        $this->assertDatabaseCount('lesson_activity_progress', 16);
        $this->assertSame(48, $lessons->sum(fn ($lesson) => count($lesson->activity['steps'])));
        $course->update(['sequential_learning' => false]);
        $this->seed(HtmlInteractiveCourseSeeder::class);
        $this->assertFalse($course->fresh()->sequential_learning);
        $this->assertDatabaseCount('lesson_activity_progress', 16);
    }
}
