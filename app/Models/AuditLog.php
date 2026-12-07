<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

#[Fillable([
    'actor_id',
    'action',
    'target_type',
    'target_id',
    'summary',
    'metadata',
    'ip_address',
])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    private const FORBIDDEN_METADATA_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'session_token',
        'remember_token',
        'candidate_id',
        'candidate',
        'selected_candidate',
        'selection',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(
        ?User $actor,
        string $action,
        string $summary,
        ?string $targetType = null,
        ?int $targetId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): self {
        $sanitized = Arr::except($metadata, self::FORBIDDEN_METADATA_KEYS);

        return self::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'summary' => mb_substr($summary, 0, 255),
            'metadata' => $sanitized !== [] ? $sanitized : null,
            'ip_address' => $ipAddress,
        ]);
    }
}
