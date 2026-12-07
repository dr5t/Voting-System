<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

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
            'voter_card_issued_at' => 'datetime',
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

    public function canAccessVoterCard(): bool
    {
        return $this->isVoter() && $this->isApproved();
    }

    public function ensureVoterCardNumber(): ?string
    {
        if (! $this->canAccessVoterCard()) {
            return null;
        }

        if ($this->voter_card_number) {
            return $this->voter_card_number;
        }

        return DB::transaction(function (): ?string {
            $locked = self::query()
                ->whereKey($this->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isVoter() || ! $locked->isApproved()) {
                return null;
            }

            if ($locked->voter_card_number) {
                $this->voter_card_number = $locked->voter_card_number;
                $this->voter_card_issued_at = $locked->voter_card_issued_at;

                return $locked->voter_card_number;
            }

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidateNumber = self::generateVoterCardNumber();

                try {
                    $locked->voter_card_number = $candidateNumber;
                    $locked->voter_card_issued_at = now();
                    $locked->save();

                    $this->voter_card_number = $locked->voter_card_number;
                    $this->voter_card_issued_at = $locked->voter_card_issued_at;

                    return $locked->voter_card_number;
                } catch (QueryException $exception) {
                    if ($attempt === 4) {
                        throw $exception;
                    }
                }
            }

            return null;
        });
    }

    private static function generateVoterCardNumber(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $bytes = random_bytes(12);
        $chars = '';

        for ($i = 0; $i < 12; $i++) {
            $chars .= $alphabet[ord($bytes[$i]) % 32];
        }

        return 'CV-'.substr($chars, 0, 4).'-'.substr($chars, 4, 4).'-'.substr($chars, 8, 4);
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
