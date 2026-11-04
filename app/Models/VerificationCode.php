<?php

namespace App\Models;

use App\Enums\VerificationPurpose;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * A one-time code emailed for a password reset. Written and checked
 * exclusively by App\Services\Auth\VerificationService; `attempts` and
 * `used_at` only change through its atomic updates.
 */
#[Fillable(['purpose', 'email', 'code_hash', 'expires_at'])]
#[Hidden(['code_hash'])]
class VerificationCode extends Model
{
    use Prunable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => VerificationPurpose::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Codes stop working after a few minutes; the rows are deleted a day later.
     *
     * @return Builder<VerificationCode>
     */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<', now()->subDay());
    }
}
