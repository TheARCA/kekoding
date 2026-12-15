<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LessonActivityProgress;
use App\Models\User;
use App\Services\ActivitySchema;
use Database\Seeders\HtmlFoundationsSeeder;
use Database\Seeders\HtmlInteractiveCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ActivityAuthoringTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->seed([HtmlFoundationsSeeder::class, HtmlInteractiveCourseSeeder::class]);
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $lesson = $course->lessons()->where('lessons.slug', 'web-dan-html')->firstOrFail();

        return [$course, $lesson, User::factory()->create(['role' => 'admin']), User::factory()->create()];
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('author-test')->plainTextToken];
    }

    public function test_visual_reading_schema_is_declarative_and_publication_requires_a_complete_diagram(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $reading = require database_path('content/html-basics/kekoding-anatomy.php');
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        foreach ([['type'=>'svg','tag'=>'p','content'=>'Teks'],['type'=>'html-element','tag'=>'script','content'=>'Teks'],['type'=>'html-element','tag'=>'p','content'=>'Teks','url'=>'https://example.com']] as $visual) {
            $this->putJson($url, ['revision'=>0,'activity'=>[...$draft,'steps'=>[...$draft['steps'],[...$reading,'visual'=>$visual]]]], $this->headers($admin))->assertUnprocessable();
        }
        $reading['visual']['content'] = '';
        $draft['steps'][] = $reading;
        $this->putJson($url, ['revision'=>0,'activity'=>$draft], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision'=>1], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('activity.steps.3.visual.content');
    }

    public function test_sequential_instruction_mapping_is_validated_and_preview_does_not_write_progress(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $definition = require database_path('content/html-basics/kekoding-introduction.php');
        $schema = app(ActivitySchema::class);
        foreach ([[['missing'], ['body-paragraph']], [['explicit-body']], [[], ['body-paragraph']]] as $groups) {
            $bad = $definition;
            $bad['steps'][2]['instruction_checks'] = $groups;
            $this->postJson('/api/v1/admin/lessons/'.$lesson->id.'/activity/preview', ['activity'=>$bad,'step_id'=>'page-body'], $this->headers($admin))->assertUnprocessable();
        }
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity/preview';
        $input = ['activity'=>$definition,'step_id'=>'page-body','html'=>'<body></body>'];
        $this->postJson($url, $input, $this->headers($admin))->assertOk()->assertJsonPath('data.passed', false)->assertJsonPath('data.instruction_passed', true)->assertJsonPath('data.completed_instruction_ids', [0]);
        $input['html'] = '<body><p>Aku sedang membangun halaman web pertamaku.</p></body>';
        $input['completed_instruction_ids'] = [0];
        $this->postJson($url, $input, $this->headers($admin))->assertOk()->assertJsonPath('data.passed', true)->assertJsonPath('data.completed_instruction_ids', [0,1]);
        $this->assertDatabaseCount('lesson_activity_progress', 0);
        $changed = $definition;
        $changed['steps'][2]['instruction_checks'] = array_reverse($changed['steps'][2]['instruction_checks']);
        $this->assertSame(array_values(array_diff(array_column($definition['steps'],'id'),['page-body'])), $schema->retained($definition,$changed));
    }

    public function test_instruction_hints_are_validated_and_edits_retain_partial_progress(): void
    {
        [$course, $lesson, $admin, $student] = $this->fixture();
        $source = require database_path('content/html-basics/kekoding-introduction.php');
        $preview = '/api/v1/admin/lessons/'.$lesson->id.'/activity/preview';
        $invalidHints = [
            [['text'=>'Hanya satu']],
            [['text'=>'Petunjuk','code'=>'','script'=>'run()'],['text'=>'Kedua']],
            [['text'=>'Petunjuk','code'=>str_repeat('x',20001)],['text'=>'Kedua']],
        ];
        foreach ($invalidHints as $hints) {
            $invalid = $source;
            $invalid['steps'][2]['instruction_hints'] = $hints;
            $this->postJson($preview, ['activity'=>$invalid,'step_id'=>'page-body'], $this->headers($admin))->assertUnprocessable();
        }
        $schema = app(ActivitySchema::class);
        $blank = $source;
        $blank['steps'][2]['instruction_hints'][0] = ['text'=>null,'code'=>null];
        $this->assertSame(['text'=>'','code'=>''], $schema->validate($blank, true)['steps'][2]['instruction_hints'][0]);
        $author = app(\App\Services\ActivityAuthoring::class);
        $saved = $author->save($lesson,$lesson->activity_revision,$source);
        $lesson = $author->publish($saved,$saved->activity_revision);
        LessonActivityProgress::create(['user_id'=>$student->id,'lesson_id'=>$lesson->id,'version'=>$lesson->activity['version'],'completed_steps'=>['first-page-title','html-anatomy'],'instruction_progress'=>['page-body'=>[0]]]);
        $source['steps'][2]['instruction_hints'][1] = ['text'=>'Petunjuk kedua diperbarui dari Studio.','code'=>'<body><p>Contoh petunjuk.</p></body>'];
        $saved = $author->save($lesson,$lesson->activity_revision,$source);
        $lesson = $author->publish($saved,$saved->activity_revision);
        $headers = $this->headers($student);
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity',$headers)->assertOk()->assertJsonPath('data.completed_step_ids',['first-page-title','html-anatomy'])->assertJsonPath('data.completed_instructions.page-body',[0]);
        $url = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
        $this->getJson($url,$headers)->assertOk()->assertJsonPath('data.activity.steps.2.instruction_hints.1.text','Petunjuk kedua diperbarui dari Studio.');
    }

    public function test_changing_reading_content_requires_rereading_without_resetting_graded_work(): void
    {
        [, $lesson, , $student] = $this->fixture();
        $schema = app(ActivitySchema::class); $author = app(\App\Services\ActivityAuthoring::class);
        $draft = $schema->editable($lesson->activity);
        $draft['steps'][] = require database_path('content/html-basics/kekoding-anatomy.php');
        $reordered = $draft;
        $reordered['steps'][3] = array_reverse($reordered['steps'][3], true);
        $reordered['steps'][3]['visual'] = array_reverse($reordered['steps'][3]['visual'], true);
        $this->assertSame(array_column($draft['steps'], 'id'), $schema->retained($draft, $reordered));
        $saved = $author->save($lesson,$lesson->activity_revision,$draft);
        $lesson = $author->publish($saved,$saved->activity_revision);
        LessonActivityProgress::create(['user_id'=>$student->id,'lesson_id'=>$lesson->id,'version'=>$lesson->activity['version'],'completed_steps'=>array_column($draft['steps'],'id')]);
        $draft['steps'][3]['visual']['content'] = 'Isi diagram diperbarui.';
        $saved = $author->save($lesson,$lesson->activity_revision,$draft);
        $lesson = $author->publish($saved,$saved->activity_revision);
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity',$this->headers($student))->assertOk()->assertJsonPath('data.all_passed',false)
            ->assertJsonPath('data.completed_step_ids',array_column(array_slice($draft['steps'],0,3),'id'));
    }

    public function test_editor_files_are_validated_and_published_without_resetting_progress(): void
    {
        [$course, $lesson, $admin, $student] = $this->fixture();
        $ids = array_column($lesson->activity['steps'], 'id');
        LessonActivityProgress::create(['user_id'=>$student->id,'lesson_id'=>$lesson->id,'version'=>$lesson->activity['version'],'completed_steps'=>$ids]);
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        foreach ([['javascript'], ['css'], [], ['html','html']] as $files) {
            $this->putJson($url, ['revision'=>0,'activity'=>[...$draft,'editor_files'=>$files]], $this->headers($admin))->assertUnprocessable();
        }
        $draft['editor_files'] = ['html','css'];
        $draft['steps'][1]['starter_html'] = '';
        $this->putJson($url, ['revision'=>0,'activity'=>$draft], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision'=>1], $this->headers($admin))->assertOk();
        $public = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
        $this->getJson($public, $this->headers($student))->assertOk()->assertJsonPath('data.activity.editor_files', ['html','css'])
            ->assertJsonPath('data.activity.steps.1.starter_html', '');
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $this->headers($student))->assertOk()->assertJsonPath('data.completed_step_ids', $ids);
    }

    public function test_introduction_is_published_as_content_without_resetting_graded_progress(): void
    {
        [$course, $lesson, $admin, $student] = $this->fixture();
        $ids = array_column($lesson->activity['steps'], 'id');
        LessonActivityProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'version' => $lesson->activity['version'], 'completed_steps' => $ids]);
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $draft['introduction'] = ['title' => 'Pengantar dari Studio', 'body' => "Paragraf pertama.\n\nParagraf kedua."];
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        $this->putJson($url, ['revision' => 0, 'activity' => $draft], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision' => 1], $this->headers($admin))->assertOk();
        $public = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
        $this->getJson($public, $this->headers($student))->assertOk()->assertJsonPath('data.activity.introduction', $draft['introduction'])
            ->assertJsonMissingPath('data.activity.steps.0.correct_option')->assertJsonMissingPath('data.activity.steps.1.rules');
        $this->getJson('/api/v1/me/lessons/'.$lesson->id.'/activity', $this->headers($student))->assertOk()
            ->assertJsonPath('data.completed_step_ids', $ids)->assertJsonPath('data.all_passed', true);
        $draft['introduction']['body'] = '';
        $this->putJson($url, ['revision' => 2, 'activity' => $draft], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision' => 3], $this->headers($admin))->assertUnprocessable()
            ->assertJsonValidationErrors('activity.introduction.body');
    }

    public function test_thumbnail_is_editable_data_and_rejects_unsafe_url_schemes(): void
    {
        [$course, , $admin] = $this->fixture();
        $url = '/api/v1/admin/courses/'.$course->id;
        $this->putJson($url, ['thumbnail_url' => '/images/html5.webp', 'thumbnail_alt' => 'Logo HTML5'], $this->headers($admin))
            ->assertOk()->assertJsonPath('data.thumbnail_url', '/images/html5.webp');
        $this->getJson('/api/v1/courses/'.$course->slug)->assertOk()->assertJsonPath('data.thumbnail_alt', 'Logo HTML5');
        foreach (['javascript:alert(1)', 'data:image/svg+xml,evil', '//example.com/image.png'] as $unsafe) {
            $this->putJson($url, ['thumbnail_url' => $unsafe], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('thumbnail_url');
        }
        $this->assertSame('/images/html5.webp', $course->fresh()->thumbnail_url);
    }

    public function test_drafts_are_private_and_incomplete_drafts_do_not_change_published_learning(): void
    {
        [$course, $lesson, $admin, $student] = $this->fixture();
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        Auth::forgetGuards();
        $this->getJson($url)->assertUnauthorized();
        $this->getJson($url, $this->headers($student))->assertForbidden();
        $this->putJson($url, ['revision' => 0, 'activity' => ['steps' => []]], $this->headers($admin))->assertOk()
            ->assertJsonPath('data.revision', 1)->assertJsonCount(0, 'data.draft.steps')
            ->assertJsonPath('data.published.version', 'html-intro-v1');
        $this->postJson($url.'/publish', ['revision' => 1], $this->headers($admin))->assertUnprocessable();
        $this->assertSame('html-intro-v1', $lesson->fresh()->activity['version']);
        $public = '/api/v1/courses/'.$course->slug.'/chapters/'.$lesson->chapter->slug.'/lessons/'.$lesson->slug;
        $this->getJson($public, $this->headers($student))->assertOk()->assertJsonCount(3, 'data.activity.steps')
            ->assertJsonMissingPath('data.activity_draft')->assertJsonMissingPath('data.activity.steps.0.correct_option')
            ->assertJsonMissingPath('data.activity.steps.1.rules');
    }

    public function test_only_unchanged_graded_steps_carry_across_multiple_releases(): void
    {
        [, $lesson, $admin, $student] = $this->fixture();
        $ids = array_column($lesson->activity['steps'], 'id');
        LessonActivityProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'version' => 'html-intro-v1', 'completed_steps' => $ids]);
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $draft['steps'][0]['explanation'] .= ' Koreksi penjelasan.';
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        $this->putJson($url, ['revision' => 0, 'activity' => $draft], $this->headers($admin))->assertOk();
        $version = $this->postJson($url.'/publish', ['revision' => 1], $this->headers($admin))->assertOk()->json('data.published.version');
        $this->assertNotSame('html-intro-v1', $version);
        $status = '/api/v1/me/lessons/'.$lesson->id.'/activity';
        $this->getJson($status, $this->headers($student))->assertOk()->assertJsonPath('data.all_passed', true);
        $draft['steps'][1]['rules'][0]['text'] = 'Judul baru';
        $this->putJson($url, ['revision' => 2, 'activity' => $draft], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision' => 3], $this->headers($admin))->assertOk();
        $this->getJson($status, $this->headers($student))->assertOk()->assertJsonPath('data.all_passed', false)
            ->assertJsonPath('data.completed_step_ids', [$ids[0], $ids[2]]);
        $this->assertDatabaseHas('lesson_activity_progress', ['user_id' => $student->id, 'version' => 'html-intro-v1']);
        $this->assertDatabaseCount('lesson_activity_progress', 1);
        $this->assertDatabaseCount('lesson_activity_releases', 3);
    }

    public function test_draft_revision_prevents_overwriting_another_admin_and_discard_is_scoped(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        $this->putJson($url, ['revision' => 0, 'activity' => $draft], $this->headers($admin))->assertOk();
        $this->putJson($url, ['revision' => 0, 'activity' => $draft], $this->headers($admin))->assertConflict();
        $this->postJson($url.'/publish', ['revision' => 0], $this->headers($admin))->assertConflict();
        $this->postJson($url.'/discard', ['revision' => 0], $this->headers($admin))->assertConflict();
        $this->postJson($url.'/discard', ['revision' => 1], $this->headers($admin))->assertOk()->assertJsonPath('data.draft', null);
        $this->assertSame('html-intro-v1', $lesson->fresh()->activity['version']);
    }

    public function test_preview_uses_the_real_grader_without_saving_or_creating_student_progress(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity/preview';
        $this->postJson($url, ['activity' => $draft, 'step_id' => 'first-heading', 'html' => '<h1>Profil Saya</h1>'], $this->headers($admin))
            ->assertOk()->assertJsonPath('data.passed', true);
        $this->postJson($url, ['activity' => $draft, 'step_id' => 'first-heading', 'html' => '<!-- <h1>Profil Saya</h1> -->'], $this->headers($admin))
            ->assertOk()->assertJsonPath('data.passed', false);
        $this->assertNull($lesson->fresh()->activity_draft);
        $this->assertDatabaseCount('lesson_activity_progress', 0);
        $this->assertDatabaseCount('lesson_activity_releases', 0);
    }

    public function test_schema_rejects_injected_rules_duplicate_ids_and_invalid_correct_choices(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $source = app(ActivitySchema::class)->editable($lesson->activity);
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        $bad = $source;
        $bad['steps'][1]['rules'][0]['tag'] = 'h1 | //script';
        $this->putJson($url, ['revision' => 0, 'activity' => $bad], $this->headers($admin))->assertUnprocessable();
        $bad = $source;
        $bad['steps'][1]['rules'][0]['attributes'] = ['onerror' => 'run()'];
        $this->putJson($url, ['revision' => 0, 'activity' => $bad], $this->headers($admin))->assertUnprocessable();
        $bad = $source;
        $bad['steps'][1]['id'] = $bad['steps'][0]['id'];
        $this->putJson($url, ['revision' => 0, 'activity' => $bad], $this->headers($admin))->assertUnprocessable();
        $bad = $source;
        $bad['steps'][1]['rules'][0]['javascript'] = 'return true';
        $this->putJson($url, ['revision' => 0, 'activity' => $bad], $this->headers($admin))->assertUnprocessable();
        $bad = $source;
        $bad['steps'][0]['correct_option'] = 'not-an-option';
        $this->putJson($url, ['revision' => 0, 'activity' => $bad], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision' => 1], $this->headers($admin))->assertUnprocessable();
        $this->assertSame('html-intro-v1', $lesson->fresh()->activity['version']);
    }

    public function test_new_interactive_lesson_can_publish_without_duplicate_markdown_and_noop_release_keeps_version(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $target = $lesson->chapter->lessons()->create(['title' => 'Aktivitas baru', 'slug' => 'aktivitas-baru', 'content' => null]);
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $url = '/api/v1/admin/lessons/'.$target->id.'/activity';
        $this->putJson($url, ['revision' => 0, 'activity' => $draft], $this->headers($admin))->assertOk();
        $version = $this->postJson($url.'/publish', ['revision' => 1], $this->headers($admin))->assertOk()->json('data.published.version');
        $this->assertSame('draft', $target->fresh()->status);
        $this->postJson('/api/v1/admin/lessons/'.$target->id.'/publish', [], $this->headers($admin))->assertOk()->assertJsonPath('data.status', 'published');
        $this->putJson($url, ['revision' => 2, 'activity' => $draft], $this->headers($admin))->assertOk();
        $this->postJson($url.'/publish', ['revision' => 3], $this->headers($admin))->assertOk()->assertJsonPath('data.published.version', $version);
        $this->assertDatabaseCount('lesson_activity_releases', 1);
    }

    public function test_every_seeded_activity_is_editable_and_publishable_through_the_schema(): void
    {
        [$course] = $this->fixture();
        foreach ($course->lessons()->get() as $lesson) {
            $definition = app(ActivitySchema::class)->validate(app(ActivitySchema::class)->editable($lesson->activity), true);
            $this->assertCount(3, $definition['steps']);
        }
    }

    public function test_empty_text_target_stays_in_draft_but_cannot_silently_publish_as_unrestricted(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $draft = app(ActivitySchema::class)->editable($lesson->activity);
        $draft['steps'][1]['rules'][0]['text'] = '';
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        $this->putJson($url, ['revision' => 0, 'activity' => $draft], $this->headers($admin))->assertOk()
            ->assertJsonPath('data.draft.steps.1.rules.0.text', '');
        $this->postJson($url.'/publish', ['revision' => 1], $this->headers($admin))->assertUnprocessable();
        $draft['steps'][1]['rules'][0]['text'] = 'Profil Saya';
        $draft['steps'][1]['rules'][0]['min_length'] = 3;
        $this->putJson($url, ['revision' => 1, 'activity' => $draft], $this->headers($admin))->assertUnprocessable();
    }

    public function test_invalid_shapes_and_excessive_payloads_return_validation_errors_without_mutation(): void
    {
        [, $lesson, $admin] = $this->fixture();
        $url = '/api/v1/admin/lessons/'.$lesson->id.'/activity';
        foreach ([['steps' => 'invalid'], ['steps' => [7]], ['steps' => [], 'summary' => str_repeat('x', 300001)]] as $activity) {
            $this->putJson($url, ['revision' => 0, 'activity' => $activity], $this->headers($admin))->assertUnprocessable();
        }
        $this->assertSame(0, $lesson->fresh()->activity_revision);
        $this->assertNull($lesson->fresh()->activity_draft);
    }
}
