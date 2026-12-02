<?php

namespace App\Models;

use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'contact',
        'is_active',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'announcements_seen_at' => 'datetime',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
    ];

    // Selects active accounts that can be assigned as Child Development Workers.
    public function scopeActiveChildDevelopmentWorkers(Builder $query): Builder
    {
        return $query->where('role', 'teacher')->where('is_active', true);
    }

    public function students(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Student::class, 'parent_id');
    }

    public function children(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_id', 'student_id')
            ->withTimestamps();
    }

    // Finds the normalized guardian profile attached to this parent login.
    public function guardianProfile(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    private ?\Illuminate\Support\Collection $activeChildrenCache = null;

    // Loads the parent's active children once for the page and shared header.
    public function activeChildren(): \Illuminate\Support\Collection
    {
        return $this->activeChildrenCache ??= Student::forGuardianLogin($this->id)->where('students.is_active', true)->get();
    }

    public function teacherStudents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Student::class, 'teacher_id');
    }

    public function markedAttendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Attendance::class, 'marked_by');
    }

    public function activities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Activity::class, 'teacher_id');
    }

    public function eccdAssessments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EccdRecord::class, 'assessed_by');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
