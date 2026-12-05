<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    /** @use HasFactory<\Database\Factories\AuditLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * Append-only. cPanel/MySQL cannot grant INSERT-only per table, so the app enforces it:
     * rows can be created but never changed or removed through Eloquent.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit log rows are immutable.'));
        static::deleting(fn () => throw new \LogicException('Audit log rows cannot be deleted.'));
    }

    public function actor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Record an event. $changedFields is a list of field NAMES; pass $safeValues only for
     * non-PII fields. Raw PII values must never be passed in.
     *
     * @param  list<string>  $changedFields
     * @param  array<string, array{old: mixed, new: mixed}>  $safeValues
     */
    public static function record(
        string $action,
        ?\Illuminate\Database\Eloquent\Model $subject = null,
        array $changedFields = [],
        array $safeValues = [],
    ): self {
        $request = request();

        return static::create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'changes' => ($changedFields || $safeValues) ? ['fields' => array_values($changedFields), 'values' => $safeValues] : null,
        ]);
    }
}
