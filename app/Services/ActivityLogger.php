<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Writes the append-only audit trail. Property keys that could carry a
 * secret are redacted before anything is persisted.
 */
class ActivityLogger
{
    /**
     * Key fragments that mark a property as sensitive.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEY_FRAGMENTS = [
        'password', 'token', 'secret', 'recovery', 'api_key', 'apikey', 'authorization', 'cookie', 'session',
    ];

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        AuditEvent $event,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
    ): ActivityLog {
        $request = request();
        $actor ??= $request->user();

        return ActivityLog::create([
            'user_id' => $actor?->getKey(),
            'event' => $event,
            'description' => Str::limit($description, 250),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $this->redact($properties),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $properties
     * @return array<array-key, mixed>
     */
    private function redact(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $properties[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $properties[$key] = $this->redact($value);
            }
        }

        return $properties;
    }

    private function isSensitiveKey(string $key): bool
    {
        $key = Str::lower($key);

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
