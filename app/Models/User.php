<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'student_id', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_VOTER = 'voter';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isVoter(): bool
    {
        return $this->role === self::ROLE_VOTER;
    }

    public function isApproved(): bool
    {
        return (bool) $this->is_approved;
    }

    public function electionParticipations(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function eligibleElections(): BelongsToMany
    {
        return $this->belongsToMany(Election::class, 'election_voters')
            ->withPivot('has_voted')
            ->withTimestamps();
    }
}
