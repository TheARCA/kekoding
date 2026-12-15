<?php

use App\Enums\AiTask;
use App\Enums\Permission;
use App\Enums\ReferenceType;
use App\Http\Controllers\Api\Admin\AccountController;
use App\Http\Controllers\Api\Admin\AdministrationController;
use App\Http\Controllers\Api\Admin\AiDraftController;
use App\Http\Controllers\Api\Admin\ApplyAiDraftController;
use App\Http\Controllers\Api\Admin\AttachmentController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\ChapterController;
use App\Http\Controllers\Api\Admin\CodeExampleController;
use App\Http\Controllers\Api\Admin\CodingChallengeController;
use App\Http\Controllers\Api\Admin\CourseController;
use App\Http\Controllers\Api\Admin\LearningReferenceController;
use App\Http\Controllers\Api\Admin\LessonController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Controllers\Api\Admin\ProgrammingLanguageController;
use App\Http\Controllers\Api\Admin\PublicationController;
use App\Http\Controllers\Api\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\Api\Admin\RoadmapController;
use App\Http\Controllers\Api\AttachmentDeliveryController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ChallengeCatalogController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\GithubAuthController;
use App\Http\Controllers\Api\GlobalSearchController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\LearningContentCatalogController;
use App\Http\Controllers\Api\LoginOtpController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PendingVerificationController;
use App\Http\Controllers\Api\SiteSettingsController;
use App\Http\Controllers\Api\Student\AiTutorController;
use App\Http\Controllers\Api\Student\BookmarkController;
use App\Http\Controllers\Api\Student\CodingSubmissionController;
use App\Http\Controllers\Api\Student\EnrollmentController;
use App\Http\Controllers\Api\Student\LearningDashboardController;
use App\Http\Controllers\Api\Student\LessonActivityController;
use App\Http\Controllers\Api\Student\LessonNoteController;
use App\Http\Controllers\Api\Student\PlaygroundController;
use App\Http\Controllers\Api\Student\QuizController;
use App\Http\Controllers\Api\Student\RoadmapProgressController;
use App\Http\Middleware\LimitAiWork;
use App\Services\GithubSignIn;
use App\Services\GoogleSignIn;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

foreach (['category', 'programming_language', 'course', 'chapter', 'lesson', 'code_example', 'attachment', 'media',
    'quiz', 'question', 'challenge', 'testCase', 'attempt', 'submission', 'playground', 'roadmap', 'step', 'entry'] as $parameter) {
    Route::pattern($parameter, '[0-9]+');
}
Route::pattern('referenceType', implode('|', array_map(fn (ReferenceType $type) => $type->path(), ReferenceType::cases())));

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/health', HealthController::class)->name('health');
    Route::get('/site-settings', [SiteSettingsController::class, 'show'])->name('site-settings.show');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/programming-languages', [ProgrammingLanguageController::class, 'index'])->name('programming-languages.index');
    Route::get('/courses', [CatalogController::class, 'index'])->name('courses.index');
    Route::get('/challenges', [ChallengeCatalogController::class, 'index'])->name('challenges.index');
    Route::get('/roadmaps', [LearningContentCatalogController::class, 'roadmaps'])->name('roadmaps.index');
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('search.index');
    Route::get('/courses/{courseSlug}', [CatalogController::class, 'course'])->name('courses.show');

    Route::middleware(['auth:sanctum', 'account.active', 'account.verified', 'cache.headers:private;no_store'])->group(function () {
        Route::get('/courses/{courseSlug}/chapters/{chapterSlug}/lessons/{lessonSlug}', [CatalogController::class, 'lesson'])
            ->name('lessons.show');
        Route::get('/challenges/{challengeSlug}', [ChallengeCatalogController::class, 'show'])->name('challenges.show');
        Route::get('/roadmaps/{roadmapSlug}', [LearningContentCatalogController::class, 'roadmap'])->name('roadmaps.show');
        Route::get('/{referenceType}', [LearningContentCatalogController::class, 'entries'])->name('references.index');
        Route::get('/{referenceType}/{referenceSlug}', [LearningContentCatalogController::class, 'entry'])->name('references.show');
        Route::get('/attachments/{attachment}/download', [AttachmentDeliveryController::class, 'download'])->name('attachments.download');
        Route::get('/attachments/{attachment}/preview', [AttachmentDeliveryController::class, 'preview'])->name('attachments.preview');
    });

    Route::prefix('auth')->name('auth.')->middleware('cache.headers:private;no_store')->group(function () {
        Route::post('/github', [GithubAuthController::class, 'start'])->middleware('throttle:github-login')->name('github.start');
        Route::get('/github/result', [GithubAuthController::class, 'result'])->name('github.result');
        Route::post('/google', [GoogleAuthController::class, 'start'])->middleware('throttle:google-login')->name('google.start');
        Route::get('/google/result', [GoogleAuthController::class, 'result'])->name('google.result');
        Route::get('/session', [AuthController::class, 'session'])->name('session');
        Route::get('/security', fn () => response()->json(['data' => ['captcha' => [
            'enabled' => (bool) config('security.captcha.enabled'),
            'site_key' => config('security.captcha.enabled') ? config('security.captcha.site_key') : null,
        ], 'google' => ['enabled' => GoogleSignIn::enabled()], 'github' => ['enabled' => GithubSignIn::enabled()]]]))->middleware('throttle:auth-security');
        Route::post('/register', [AuthController::class, 'register'])->middleware(['throttle:registration', 'human'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->middleware(['throttle:login', 'human'])->name('login');
        Route::post('/login/otp', [LoginOtpController::class, 'verify'])->middleware('throttle:login-otp')->name('login.otp');
        Route::post('/login/otp/resend', [LoginOtpController::class, 'resend'])->middleware('throttle:login-otp-resend')->name('login.otp.resend');
        Route::post('/forgot-password', [PasswordController::class, 'forgot'])->middleware(['throttle:forgot-password', 'human'])->name('forgot-password');
        Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:reset-password')->name('reset-password');

        // Ticket/signed-link endpoints never start or renew a browser session.
        // A late response from an old verification tab must not overwrite a login cookie.
        Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
            ->whereNumber('id')->where('hash', '[a-f0-9]{40}')
            ->middleware(['signed:relative', 'throttle:verification-check'])->name('verification.verify');
        Route::post('/email/verification/status', [PendingVerificationController::class, 'status'])
            ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
            ->middleware('throttle:verification-pending')->name('verification.status');
        Route::post('/email/verification/resend', [PendingVerificationController::class, 'resend'])
            ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
            ->middleware('throttle:verification-resend-guest')->name('verification.resend');

        Route::middleware(['auth:sanctum', 'account.active', 'cache.headers:private;no_store'])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::patch('/me', [AuthController::class, 'updateProfile'])->name('update-profile');
            Route::put('/password', [PasswordController::class, 'change'])->middleware('throttle:password-change')->name('change-password');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
                ->middleware('throttle:verification-send')->name('verification.send');

        });
    });

    Route::prefix('me')->name('me.')->middleware([
        'auth:sanctum', 'account.active', 'account.verified', 'can:'.Permission::AccessLearning->value, 'cache.headers:private;no_store',
    ])->group(function () {
        Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('/enrollments/{course}', [EnrollmentController::class, 'show'])->name('enrollments.show');
        Route::put('/enrollments/{course}', [EnrollmentController::class, 'enroll'])->name('enrollments.store');
        Route::post('/enrollments/{course}/lessons/{lesson}/visit', [EnrollmentController::class, 'visit'])->name('lessons.visit');
        Route::put('/enrollments/{course}/lessons/{lesson}/completion', [EnrollmentController::class, 'complete'])->name('lessons.complete');
        Route::delete('/enrollments/{course}/lessons/{lesson}/completion', [EnrollmentController::class, 'reopen'])->name('lessons.reopen');
        Route::get('/history', [LearningDashboardController::class, 'history'])->name('history');
        Route::get('/continue-learning', [LearningDashboardController::class, 'resume'])->name('continue-learning');
        Route::get('/statistics', [LearningDashboardController::class, 'statistics'])->name('statistics');
        Route::get('/dashboard', [LearningDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
        Route::put('/bookmarks/courses/{course}', [BookmarkController::class, 'storeCourse'])->name('bookmarks.course');
        Route::put('/bookmarks/lessons/{lesson}', [BookmarkController::class, 'storeLesson'])->name('bookmarks.lesson');
        Route::delete('/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->whereNumber('bookmark')->name('bookmarks.destroy');
        Route::post('/lessons/{lesson}/notes', [LessonNoteController::class, 'store'])->name('notes.store');
        Route::get('/lessons/{lesson}/activity', [LessonActivityController::class, 'show'])->name('lesson-activity.show');
        Route::post('/lessons/{lesson}/activity/check', [LessonActivityController::class, 'submit'])->middleware('throttle:lesson-checks')->name('lesson-activity.check');
        Route::get('/notes', [LessonNoteController::class, 'index'])->name('notes.index');
        Route::get('/notes/{note}', [LessonNoteController::class, 'show'])->whereNumber('note')->name('notes.show');
        Route::patch('/notes/{note}', [LessonNoteController::class, 'update'])->whereNumber('note')->name('notes.update');
        Route::delete('/notes/{note}', [LessonNoteController::class, 'destroy'])->whereNumber('note')->name('notes.destroy');
        Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
        Route::post('/quizzes/{quiz}/attempts', [QuizController::class, 'submit'])->name('quizzes.submit');
        Route::get('/quiz-attempts', [QuizController::class, 'history'])->name('quiz-attempts.index');
        Route::get('/quiz-attempts/{attempt}', [QuizController::class, 'attempt'])->name('quiz-attempts.show');
        Route::post('/challenges/{challenge}/submissions', [CodingSubmissionController::class, 'store'])
            ->middleware('throttle:challenge-submissions')->name('challenges.submit');
        Route::get('/coding-submissions', [CodingSubmissionController::class, 'index'])->name('coding-submissions.index');
        Route::get('/coding-submissions/{submission}', [CodingSubmissionController::class, 'show'])->name('coding-submissions.show');
        Route::apiResource('playgrounds', PlaygroundController::class);
        Route::get('/roadmaps/{roadmap}/progress', [RoadmapProgressController::class, 'show'])->name('roadmaps.progress');
        Route::put('/roadmaps/{roadmap}/steps/{step}/completion', [RoadmapProgressController::class, 'complete'])->name('roadmaps.steps.complete');
        Route::delete('/roadmaps/{roadmap}/steps/{step}/completion', [RoadmapProgressController::class, 'reopen'])->name('roadmaps.steps.reopen');
        Route::get('/ai-limits', fn () => response()->json(['data' => [
            'per_minute' => max(1, (int) config('gemini.requests_per_user_per_minute')),
            'per_day' => max(1, (int) config('gemini.requests_per_user_per_day')),
            'cooldown_seconds' => max(0, (int) config('gemini.request_cooldown_seconds')),
        ]]));
        Route::post('/ai/{task}', [AiTutorController::class, 'assist'])->middleware([LimitAiWork::class, 'throttle:learning-ai'])->whereIn('task', [
            AiTask::LessonSummary->value, AiTask::ExplainCode->value, AiTask::ExplainError->value,
            AiTask::ChallengeHint->value, AiTask::CodeReview->value,
            AiTask::LessonQuestion->value, AiTask::LessonHint->value,
        ])->name('ai.assist');
    });

    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'account.active', 'account.verified', 'can:'.Permission::ManageAccounts->value])->group(function () {
        Route::middleware('cache.headers:private;no_store')->group(function () {
            Route::apiResource('users', AccountController::class)->whereNumber('user');
            Route::get('/dashboard', [AdministrationController::class, 'dashboard'])->name('dashboard');
            Route::get('/activity-logs', [AdministrationController::class, 'activity'])->name('activity-logs.index');
            Route::get('/site-settings', [SiteSettingsController::class, 'show'])->name('site-settings.show');
            Route::patch('/site-settings', [SiteSettingsController::class, 'update'])->name('site-settings.update');
        });
        Route::patch('/users/{user}/role', [AccountController::class, 'updateRole'])->whereNumber('user')->name('users.role');
        Route::patch('/users/{user}/status', [AccountController::class, 'updateStatus'])->whereNumber('user')->name('users.status');
        Route::get('/roles', [AccountController::class, 'permissions'])->name('roles.index');
        Route::put('/roles/{role}/permissions', [AccountController::class, 'updatePermissions'])->whereIn('role', ['student', 'admin'])->name('roles.permissions');
    });

    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'account.active', 'account.verified', 'can:'.Permission::ManageContent->value])->group(function () {
        Route::get('/publications', PublicationController::class)->name('publications.index');
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('programming-languages', ProgrammingLanguageController::class);
        Route::apiResource('courses', CourseController::class);
        Route::apiResource('courses.chapters', ChapterController::class)->shallow();
        Route::apiResource('chapters.lessons', LessonController::class)->shallow();
        Route::get('/lessons/{lesson}/activity', [App\Http\Controllers\Api\Admin\LessonActivityController::class, 'show'])->name('lesson-activity.show');
        Route::put('/lessons/{lesson}/activity', [App\Http\Controllers\Api\Admin\LessonActivityController::class, 'save'])->name('lesson-activity.save');
        Route::post('/lessons/{lesson}/activity/publish', [App\Http\Controllers\Api\Admin\LessonActivityController::class, 'publish'])->name('lesson-activity.publish');
        Route::post('/lessons/{lesson}/activity/discard', [App\Http\Controllers\Api\Admin\LessonActivityController::class, 'discard'])->name('lesson-activity.discard');
        Route::post('/lessons/{lesson}/activity/preview', [App\Http\Controllers\Api\Admin\LessonActivityController::class, 'preview'])->middleware('throttle:lesson-checks')->name('lesson-activity.preview');
        Route::apiResource('lessons.code-examples', CodeExampleController::class)->shallow();
        Route::apiResource('media', MediaController::class)->parameters(['media' => 'media']);
        Route::get('/media/{media}/download', [MediaController::class, 'download'])->name('media.download');
        Route::get('/media/{media}/preview', [MediaController::class, 'preview'])->name('media.preview');
        Route::apiResource('lessons.attachments', AttachmentController::class)->shallow()->except('show');
        Route::put('/courses/{course}/prerequisites', [CourseController::class, 'updatePrerequisites'])->name('courses.prerequisites');
        Route::post('/courses/{course}/publish', [CourseController::class, 'publish'])->name('courses.publish');
        Route::post('/courses/{course}/unpublish', [CourseController::class, 'unpublish'])->name('courses.unpublish');
        Route::post('/lessons/{lesson}/publish', [LessonController::class, 'publish'])->name('lessons.publish');
        Route::post('/lessons/{lesson}/unpublish', [LessonController::class, 'unpublish'])->name('lessons.unpublish');
        Route::apiResource('lessons.quizzes', AdminQuizController::class)->shallow();
        Route::post('/quizzes/{quiz}/publish', [AdminQuizController::class, 'publish'])->name('quizzes.publish');
        Route::post('/quizzes/{quiz}/unpublish', [AdminQuizController::class, 'unpublish'])->name('quizzes.unpublish');
        Route::post('/quizzes/{quiz}/questions', [AdminQuizController::class, 'storeQuestion'])->name('quizzes.questions.store');
        Route::patch('/quiz-questions/{question}', [AdminQuizController::class, 'updateQuestion'])->name('quiz-questions.update');
        Route::delete('/quiz-questions/{question}', [AdminQuizController::class, 'destroyQuestion'])->name('quiz-questions.destroy');
        Route::apiResource('challenges', CodingChallengeController::class);
        Route::post('/challenges/{challenge}/publish', [CodingChallengeController::class, 'publish'])->name('challenges.publish');
        Route::post('/challenges/{challenge}/unpublish', [CodingChallengeController::class, 'unpublish'])->name('challenges.unpublish');
        Route::post('/challenges/{challenge}/test-cases', [CodingChallengeController::class, 'storeTestCase'])->name('challenges.test-cases.store');
        Route::patch('/challenge-test-cases/{testCase}', [CodingChallengeController::class, 'updateTestCase'])->name('challenge-test-cases.update');
        Route::delete('/challenge-test-cases/{testCase}', [CodingChallengeController::class, 'destroyTestCase'])->name('challenge-test-cases.destroy');
        Route::apiResource('roadmaps', RoadmapController::class);
        Route::post('/roadmaps/{roadmap}/publish', [RoadmapController::class, 'publish'])->name('roadmaps.publish');
        Route::post('/roadmaps/{roadmap}/unpublish', [RoadmapController::class, 'unpublish'])->name('roadmaps.unpublish');
        Route::post('/roadmaps/{roadmap}/steps', [RoadmapController::class, 'storeStep'])->name('roadmaps.steps.store');
        Route::patch('/roadmap-steps/{step}', [RoadmapController::class, 'updateStep'])->name('roadmap-steps.update');
        Route::delete('/roadmap-steps/{step}', [RoadmapController::class, 'destroyStep'])->name('roadmap-steps.destroy');
        Route::prefix('{referenceType}')->name('references.')->group(function () {
            Route::get('/', [LearningReferenceController::class, 'index'])->name('index');
            Route::post('/', [LearningReferenceController::class, 'store'])->name('store');
            Route::get('/{entry}', [LearningReferenceController::class, 'show'])->name('show');
            Route::patch('/{entry}', [LearningReferenceController::class, 'update'])->name('update');
            Route::delete('/{entry}', [LearningReferenceController::class, 'destroy'])->name('destroy');
            Route::post('/{entry}/publish', [LearningReferenceController::class, 'publish'])->name('publish');
            Route::post('/{entry}/unpublish', [LearningReferenceController::class, 'unpublish'])->name('unpublish');
        });
    });

    Route::prefix('admin')->name('admin.')->middleware([
        'auth:sanctum', 'account.active', 'account.verified', 'can:'.Permission::ManageContent->value, 'can:'.Permission::GenerateAi->value,
        'cache.headers:private;no_store',
    ])->group(function () {
        Route::get('/ai/drafts', [AiDraftController::class, 'index'])->name('ai.drafts.index');
        Route::get('/ai/drafts/{draft}', [AiDraftController::class, 'show'])->whereNumber('draft')->name('ai.drafts.show');
        Route::patch('/ai/drafts/{draft}', [AiDraftController::class, 'update'])->whereNumber('draft')->name('ai.drafts.update');
        Route::post('/ai/drafts/{draft}/apply', ApplyAiDraftController::class)->whereNumber('draft')->name('ai.drafts.apply');
        Route::post('/ai/drafts/{draft}/review', [AiDraftController::class, 'review'])->whereNumber('draft')->name('ai.drafts.review');
        Route::post('/chapters/{chapter}/ai/lesson-drafts', [AiDraftController::class, 'lesson'])
            ->middleware([LimitAiWork::class, 'throttle:learning-ai'])->name('ai.lesson-drafts');
        Route::post('/ai/drafts/{task}', [AiDraftController::class, 'generate'])->middleware([LimitAiWork::class, 'throttle:learning-ai'])->whereIn('task', [
            AiTask::Lesson->value, AiTask::CodeExample->value, AiTask::Quiz->value, AiTask::Challenge->value,
            AiTask::LessonSummary->value, AiTask::Seo->value,
        ])->name('ai.drafts.generate');
    });
});
