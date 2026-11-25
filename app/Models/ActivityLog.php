<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Append-only audit trail entry. Written exclusively by
 * App\Services\ActivityLogger, which strips secrets from `properties`.
 */
#[Fillable(['user_id', 'event', 'description', 'subject_type', 'subject_id', 'properties', 'ip_address', 'user_agent'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Entries are never changed or removed once written, so the trail stays
     * a reliable record. (A database restore replaces the table as a whole,
     * below the model layer, and is itself audited.)
     */
    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Audit log entries are append-only and cannot be changed.');
        });

        static::deleting(function (): void {
            throw new LogicException('Audit log entries are append-only and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'properties' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
