<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Auth\AuthenticationProxy;
use App\Support\FoundrioData;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * System settings managed in the Super Admin panel, stored as JSON in
 * `system_settings`. Only keys defined in DEFINITIONS can be read or
 * written. Secret values (the SMTP password) are encrypted with the
 * application key before they are stored and are never returned to a view:
 * callers can only ask whether one is set.
 *
 * Settings are read once per request; a saved or deleted setting clears the
 * cache (see AppServiceProvider).
 */
class SystemSettings
{
    /**
     * key => [type, default]. A `secret` is stored encrypted.
     *
     * @var array<string, array{0: 'string'|'int'|'bool'|'secret', 1: mixed}>
     */
    public const DEFINITIONS = [
        'company.name' => ['string', null],
        'company.email' => ['string', null],
        'company.phone' => ['string', null],
        'company.address' => ['string', null],
        'company.website' => ['string', null],
        'company.logo' => ['string', null],

        'notifications.security_alerts' => ['bool', true],
        'notifications.project_approvals' => ['bool', true],
        'notifications.email_copies' => ['bool', false],

        'mail.enabled' => ['bool', false],
        'mail.host' => ['string', null],
        'mail.port' => ['int', 587],
        'mail.encryption' => ['string', 'tls'],
        'mail.username' => ['string', null],
        'mail.password' => ['secret', null],
        'mail.from_address' => ['string', null],
        'mail.from_name' => ['string', null],

        'security.max_failed_attempts' => ['int', AuthenticationProxy::MAX_FAILED_ATTEMPTS],
        'security.lockout_minutes' => ['int', AuthenticationProxy::DECAY_SECONDS / 60],
    ];

    /**
     * @var array<string, string|null>|null key => stored (encoded) value
     */
    private ?array $stored = null;

    private ?Request $loadedFor = null;

    public function __construct(private FoundrioData $foundrio) {}

    /**
     * The setting's value, or its default when it has never been set.
     * Secrets cannot be read here; see secret().
     */
    public function get(string $key): mixed
    {
        [$type, $default] = $this->definition($key);

        if ($type === 'secret') {
            throw new InvalidArgumentException("[{$key}] is a secret; use secret() inside the code that needs it.");
        }

        $stored = $this->stored()[$key] ?? null;

        if ($stored === null) {
            return $this->defaultFor($key, $default);
        }

        $value = json_decode($stored, true);

        return match ($type) {
            'int' => (int) $value,
            'bool' => (bool) $value,
            default => $value === null ? null : (string) $value,
        };
    }

    /**
     * Whether a secret has been stored, without revealing it.
     */
    public function hasSecret(string $key): bool
    {
        $this->assertSecret($key);

        return ($this->stored()[$key] ?? null) !== null;
    }

    /**
     * The decrypted secret, for the code that uses it (never for a view).
     * A secret that can no longer be decrypted (e.g. after the application
     * key changed) counts as not set.
     */
    public function secret(string $key): ?string
    {
        $this->assertSecret($key);

        $stored = $this->stored()[$key] ?? null;

        if ($stored === null) {
            return null;
        }

        try {
            return (string) json_decode(Crypt::decryptString($stored), true);
        } catch (DecryptException $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Store the given values. `null` removes a setting (back to its default).
     * Returns the keys whose value changed; the values themselves are left
     * out so a secret is never handed to the audit log.
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function put(array $values, ?User $actor = null): array
    {
        $changed = [];

        DB::transaction(function () use ($values, $actor, &$changed): void {
            foreach ($values as $key => $value) {
                [$type] = $this->definition($key);

                if ($value === null || $value === '') {
                    $deleted = SystemSetting::query()->where('key', $key)->delete();

                    if ($deleted > 0) {
                        $changed[] = $key;
                    }

                    continue;
                }

                $normalized = match ($type) {
                    'int' => (int) $value,
                    'bool' => (bool) $value,
                    default => (string) $value,
                };

                if ($type !== 'secret' && ($this->stored()[$key] ?? null) === json_encode($normalized)) {
                    continue;
                }

                $setting = SystemSetting::query()->firstOrNew(['key' => $key]);
                $setting->value = $type === 'secret' ? Crypt::encryptString((string) json_encode($normalized)) : json_encode($normalized);
                $setting->updated_by = $actor?->id;
                $setting->save();

                $changed[] = $key;
            }
        });

        $this->flush();

        return $changed;
    }

    public function companyName(): string
    {
        return (string) $this->get('company.name');
    }

    public function maxFailedAttempts(): int
    {
        return max(1, (int) $this->get('security.max_failed_attempts'));
    }

    public function lockoutSeconds(): int
    {
        return max(60, (int) $this->get('security.lockout_minutes') * 60);
    }

    public function notifies(string $channel): bool
    {
        return (bool) $this->get("notifications.{$channel}");
    }

    /**
     * Whether a Super Admin switched on the SMTP server stored here, and it
     * is complete enough to use.
     */
    public function usesCustomMailServer(): bool
    {
        return $this->get('mail.enabled') && filled($this->get('mail.host')) && filled($this->get('mail.from_address'));
    }

    /**
     * The stored SMTP server as a Laravel mailer configuration.
     *
     * @return array<string, mixed>
     */
    public function smtpMailerConfig(): array
    {
        $encryption = (string) $this->get('mail.encryption');

        return [
            'transport' => 'smtp',
            'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'host' => (string) $this->get('mail.host'),
            'port' => (int) $this->get('mail.port'),
            'username' => $this->get('mail.username'),
            'password' => $this->secret('mail.password'),
            'timeout' => 15,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
        ];
    }

    /**
     * @return array{address: string, name: string}
     */
    public function mailFrom(): array
    {
        return [
            'address' => (string) $this->get('mail.from_address'),
            'name' => (string) ($this->get('mail.from_name') ?: $this->companyName()),
        ];
    }

    /**
     * Point the application's default mailer at the stored SMTP server when
     * a Super Admin enabled it. Called when the mail manager is first
     * resolved (AppServiceProvider). Without a usable stored server, or when
     * the settings cannot be read, the .env configuration stays in force.
     */
    public function applyMailConfiguration(): void
    {
        try {
            if (! $this->usesCustomMailServer()) {
                return;
            }

            config([
                'mail.mailers.system_smtp' => $this->smtpMailerConfig(),
                'mail.default' => 'system_smtp',
                'mail.from' => $this->mailFrom(),
            ]);
        } catch (QueryException $exception) {
            report($exception);
        }
    }

    /**
     * Forget the cached settings so the next read uses the database.
     */
    public function flush(): void
    {
        $this->stored = null;
        $this->loadedFor = null;
    }

    /**
     * @return array{0: 'string'|'int'|'bool'|'secret', 1: mixed}
     */
    private function definition(string $key): array
    {
        if (! array_key_exists($key, self::DEFINITIONS)) {
            throw new InvalidArgumentException("Unknown system setting [{$key}].");
        }

        return self::DEFINITIONS[$key];
    }

    private function assertSecret(string $key): void
    {
        if ($this->definition($key)[0] !== 'secret') {
            throw new InvalidArgumentException("[{$key}] is not a secret setting.");
        }
    }

    /**
     * Company details default to the published company facts.
     */
    private function defaultFor(string $key, mixed $default): mixed
    {
        $company = $this->foundrio->company();

        return match ($key) {
            'company.name' => $company['name'] ?? config('site.name'),
            'company.email' => $company['emails'][0] ?? null,
            'company.phone' => $company['phone'] ?? null,
            'company.address' => $company['address'] ?? null,
            'company.website' => config('app.url'),
            default => $default,
        };
    }

    /**
     * @return array<string, string|null>
     */
    private function stored(): array
    {
        $request = app('request');

        if ($this->stored === null || $this->loadedFor !== $request) {
            $this->stored = SystemSetting::query()->pluck('value', 'key')->all();
            $this->loadedFor = $request;
        }

        return $this->stored;
    }
}
