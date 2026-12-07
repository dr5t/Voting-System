<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'election_id',
    'name',
    'department',
    'photo_url',
    'manifesto',
    'display_order',
])]
class Candidate extends Model
{
    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = collect($parts)->filter()->take(2)->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)));

        return $letters->implode('') ?: 'CV';
    }

    public function safePhotoUrl(): ?string
    {
        if (! $this->photo_url) {
            return null;
        }

        return Str::startsWith($this->photo_url, ['https://', 'http://']) ? $this->photo_url : null;
    }
}
