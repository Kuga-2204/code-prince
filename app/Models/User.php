<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_image',
        'reg_no',
        'faculty_id',
        'dept',
        'year',
        'section',
        'phone',
    ];

    protected static function booted(): void
    {
        // role is the source of truth; is_admin stays in sync for older code paths.
        static::saving(function (User $u) {
            if ($u->isDirty('is_admin') && !$u->isDirty('role')) {
                $u->role = $u->is_admin ? 'admin' : ($u->role === 'admin' ? 'student' : $u->role);
            }
            $u->is_admin = $u->role === 'admin';
        });
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isFaculty(): bool { return $this->role === 'faculty'; }
    public function isStudent(): bool { return $this->role === 'student'; }

    /** Faculty: course assignments (course + dept/year/section). */
    public function assignments(): HasMany
    {
        return $this->hasMany(CourseFaculty::class);
    }

    /** Faculty: students explicitly mapped to them. */
    public function mappedStudents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'faculty_student', 'faculty_id', 'student_id');
    }

    /** Student: faculty explicitly mapped to them. */
    public function mappedFaculty(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'faculty_student', 'student_id', 'faculty_id');
    }


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
    ];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)->withTimestamps();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /** Ids of courses this user may open (admins: all). */
    public function accessibleCourseIds(): \Illuminate\Support\Collection
    {
        if ($this->isFaculty()) {
            return $this->assignments()->pluck('course_id')->unique()->values();
        }
        $q = $this->is_admin ? Course::query() : $this->courses()->where("courses.is_active", true);
        return $q->pluck("courses.id");
    }

    public function canAccessProblem(Problem $problem): bool
    {
        if ($this->is_admin) return true;
        if ($this->isFaculty()) return $this->accessibleCourseIds()->contains($problem->course_id);
        return $problem->is_published && $this->accessibleCourseIds()->contains($problem->course_id);
    }

    public function exploredProblems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class, "explored_problems")->withPivot("status");
    }
}
