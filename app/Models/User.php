<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const COURSES = ['BSIT', 'BSCS', 'BSHM', 'BSTM', 'BSBA'];

    protected $fillable = [
        'student_id',
        'name',
        'email',
        'password',
        'course',
        'year_level',
        'section',
        'role',
        'is_active',
        'must_change_password',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'year_level' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    /** Records that this student voted (never what they voted for). */
    public function electionVotes(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function hasVotedIn(Election $election): bool
    {
        return $this->electionVotes()->where('election_id', $election->id)->exists();
    }

    public function scopeStudents(Builder $query): void
    {
        $query->where('role', UserRole::Student);
    }

    public function getRememberTokenName(): string
    {
        return ''; // "Remember me" is disabled: students often vote on shared lab computers.
    }
}
