<?php

namespace App\Models;

use App\Enums\Permission;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = ['role' => 'student', 'status' => 'active'];

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function learningActivities(): HasManyThrough
    {
        return $this->hasManyThrough(LearningActivity::class, Enrollment::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function lessonNotes(): HasMany
    {
        return $this->hasMany(LessonNote::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function codingSubmissions(): HasMany
    {
        return $this->hasMany(CodingSubmission::class);
    }

    public function playgrounds(): HasMany
    {
        return $this->hasMany(Playground::class);
    }

    public function roadmapStepCompletions(): HasMany
    {
        return $this->hasMany(RoadmapStepCompletion::class);
    }

    public function hasPermission(Permission $permission): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($permission === Permission::ManageAccounts) {
            return $this->role === 'admin';
        }

        return DB::table('role_permissions')->where('role', $this->role)
            ->where('permission', $permission->value)->exists();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
        'github_id',
        'first_login_without_otp',
        'first_login_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'first_login_without_otp' => 'boolean',
            'first_login_at' => 'datetime',
        ];
    }
}
