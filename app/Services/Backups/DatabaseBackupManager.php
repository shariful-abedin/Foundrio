<?php

namespace App\Services\Backups;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\PermissionRegistry;
use App\Services\SystemSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;

/**
 * Database backup and restore for the Super Admin panel. Works on any
 * database Laravel supports, without shell access or database credentials.
 *
 * A backup file has two lines: a JSON header with display details (format,
 * kind, date, author, table and row counts) and the payload, every
 * application table's rows, gzip-compressed and encrypted with the
 * application key (authenticated encryption, so a modified file is
 * rejected). Files live on the private `backups` disk, which has no URL.
 *
 * Restoring checks that the backup was made with the same database structure
 * (the same migrations), takes a safety backup of the current data first,
 * then replaces every backed-up table in a single transaction, deleting
 * dependent tables before the tables they reference and inserting in the
 * opposite order.
 */
class DatabaseBackupManager
{
    public const DISK = 'backups';

    public const FORMAT = 'foundrio-backup';

    public const VERSION = 1;

    public const MAX_UPLOAD_KILOBYTES = 51200;

    public const FILE_PATTERN = '/^foundrio-backup-\d{8}-\d{6}-[a-z0-9]{6}\.fbk$/';

    /**
     * Transient state and the schema history: never backed up or restored.
     *
     * @var list<string>
     */
    private const EXCLUDED_TABLES = [
        'migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'password_reset_tokens', 'verification_codes',
    ];

    private const INSERT_CHUNK = 200;

    public function __construct(private ActivityLogger $logger) {}

    /**
     * Backups on disk, newest first.
     *
     * @return Collection<int, array{name: string, size: int, created_at: Carbon, kind: string, created_by: string|null, tables: int|null, rows: int|null}>
     */
    public function list(): Collection
    {
        return collect($this->disk()->files())
            ->filter(fn (string $name): bool => preg_match(self::FILE_PATTERN, $name) === 1)
            ->map(fn (string $name): array => $this->describe($name))
            ->sortByDesc('name')
            ->values();
    }

    public function exists(string $name): bool
    {
        return preg_match(self::FILE_PATTERN, $name) === 1 && $this->disk()->exists($name);
    }

    /**
     * Write a backup of every application table and return its details.
     *
     * @param  string  $kind  "manual", "pre-restore" or "uploaded"
     * @return array{name: string, size: int, created_at: Carbon, kind: string, created_by: string|null, tables: int|null, rows: int|null}
     */
    public function create(?User $actor, string $kind = 'manual'): array
    {
        $payload = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'kind' => $kind,
            'created_at' => now()->toIso8601String(),
            'created_by' => $actor?->name,
            'driver' => DB::getDriverName(),
            'migrations' => $this->migrations(),
            'tables' => [],
        ];

        foreach ($this->tables() as $table) {
            $query = DB::table($table);

            if (Schema::hasColumn($table, 'id')) {
                $query->orderBy('id');
            }

            $payload['tables'][$table] = $query->get()->map(fn (object $row): array => (array) $row)->all();
        }

        $name = $this->store($payload);

        $this->logger->log(AuditEvent::BackupCreated, $kind === 'pre-restore' ? 'Created a safety backup before a restore' : 'Created a database backup', properties: [
            'file' => $name,
            'kind' => $kind,
            'tables' => count($payload['tables']),
            'rows' => $this->rowCount($payload),
        ], actor: $actor);

        return $this->describe($name);
    }

    /**
     * Check an uploaded backup and keep it under a new generated name.
     *
     * @throws InvalidBackupException
     */
    public function import(UploadedFile $file, User $actor): string
    {
        $payload = $this->decode((string) $file->get());
        $payload['kind'] = 'uploaded';

        $name = $this->store($payload);

        $this->logger->log(AuditEvent::BackupUploaded, 'Uploaded a database backup', properties: [
            'file' => $name,
            'original_name' => Str::limit($file->getClientOriginalName(), 120, ''),
            'made_at' => $payload['created_at'] ?? null,
        ], actor: $actor);

        return $name;
    }

    /**
     * The decrypted contents of a stored backup.
     *
     * @return array{format: string, version: int, kind: string, created_at: string, created_by: string|null, migrations: list<string>, tables: array<string, list<array<string, mixed>>>}
     *
     * @throws InvalidBackupException
     */
    public function read(string $name): array
    {
        if (! $this->exists($name)) {
            throw new InvalidBackupException(__('That backup does not exist.'));
        }

        return $this->decode((string) $this->disk()->get($name));
    }

    /**
     * Replace the application's data with the backup's. A safety backup of
     * the current data is taken first. Returns the safety backup's name.
     *
     * @return array{safety_backup: string, tables: int, rows: int, actor_kept: bool}
     *
     * @throws InvalidBackupException
     */
    public function restore(string $name, User $actor): array
    {
        $payload = $this->read($name);

        $this->assertCompatible($payload);

        $safety = $this->create($actor, 'pre-restore');

        $tables = $this->dependencyOrder(array_keys($payload['tables']));

        DB::transaction(function () use ($payload, $tables): void {
            foreach (array_reverse($tables) as $table) {
                DB::table($table)->delete();
            }

            foreach ($tables as $table) {
                foreach (array_chunk($payload['tables'][$table], self::INSERT_CHUNK) as $rows) {
                    DB::table($table)->insert($rows);
                }
            }
        });

        // Cached settings and permissions now describe the old data.
        app(SystemSettings::class)->flush();
        app(PermissionRegistry::class)->flush();

        // The restored data may not contain the account that restored it;
        // that session cannot continue, and the record names them instead.
        $actorKept = User::query()->whereKey($actor->id)->where('role', $actor->role)->exists();

        if (! $actorKept) {
            Auth::guard('web')->logout();
        }

        $this->logger->log(AuditEvent::BackupRestored, 'Restored the database from a backup', properties: [
            'file' => $name,
            'made_at' => $payload['created_at'],
            'safety_backup' => $safety['name'],
            'restored_by' => "{$actor->name} <{$actor->email}>",
            'tables' => count($tables),
            'rows' => $this->rowCount($payload),
        ], actor: $actorKept ? $actor : null);

        return [
            'safety_backup' => $safety['name'],
            'tables' => count($tables),
            'rows' => $this->rowCount($payload),
            'actor_kept' => $actorKept,
        ];
    }

    public function delete(string $name, User $actor): void
    {
        if (! $this->exists($name)) {
            throw new InvalidBackupException(__('That backup does not exist.'));
        }

        $this->disk()->delete($name);

        $this->logger->log(AuditEvent::BackupDeleted, 'Deleted a database backup', properties: ['file' => $name], actor: $actor);
    }

    /**
     * @return array{name: string, size: int, created_at: Carbon, kind: string, created_by: string|null, tables: int|null, rows: int|null}
     */
    public function describe(string $name): array
    {
        $header = $this->header($name);

        return [
            'name' => $name,
            'size' => (int) $this->disk()->size($name),
            'created_at' => isset($header['created_at']) ? Carbon::parse($header['created_at']) : Carbon::createFromTimestamp($this->disk()->lastModified($name)),
            'kind' => (string) ($header['kind'] ?? 'manual'),
            'created_by' => isset($header['created_by']) ? (string) $header['created_by'] : null,
            'tables' => isset($header['tables']) ? (int) $header['tables'] : null,
            'rows' => isset($header['rows']) ? (int) $header['rows'] : null,
        ];
    }

    /**
     * Whether the backup was made with the current database structure.
     *
     * @param  array{migrations: list<string>}  $payload
     */
    public function isCompatible(array $payload): bool
    {
        $current = $this->migrations();
        $backup = $payload['migrations'];
        sort($backup);

        return $current === $backup;
    }

    /**
     * @param  array{migrations: list<string>, tables: array<string, mixed>}  $payload
     *
     * @throws InvalidBackupException
     */
    private function assertCompatible(array $payload): void
    {
        if (! $this->isCompatible($payload)) {
            throw new InvalidBackupException(__('This backup was made with a different database structure (other migrations) and cannot be restored safely.'));
        }

        $missing = array_diff($this->tables(), array_keys($payload['tables']));
        $unknown = array_diff(array_keys($payload['tables']), $this->tables());

        if ($missing !== [] || $unknown !== []) {
            throw new InvalidBackupException(__('The tables in this backup do not match the database.'));
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function store(array $payload): string
    {
        $name = sprintf('foundrio-backup-%s-%s.fbk', now()->format('Ymd-His'), Str::lower(Str::random(6)));

        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encrypted = Crypt::encryptString((string) gzencode($json, 6));

        $header = json_encode([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'kind' => $payload['kind'],
            'created_at' => $payload['created_at'],
            'created_by' => $payload['created_by'],
            'tables' => count($payload['tables']),
            'rows' => $this->rowCount($payload),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $this->disk()->put($name, $header."\n".$encrypted);

        return $name;
    }

    /**
     * @return array{format: string, version: int, kind: string, created_at: string, created_by: string|null, migrations: list<string>, tables: array<string, list<array<string, mixed>>>}
     *
     * @throws InvalidBackupException
     */
    private function decode(string $contents): array
    {
        $parts = explode("\n", $contents, 2);

        if (count($parts) !== 2) {
            throw new InvalidBackupException(__('This file is not a Foundrio backup.'));
        }

        try {
            $json = gzdecode(Crypt::decryptString(trim($parts[1])));
            $payload = $json === false ? null : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            throw new InvalidBackupException(__('This backup cannot be read: it was changed after it was made, or it belongs to another installation (a different application key).'));
        }

        if (! is_array($payload)
            || ($payload['format'] ?? null) !== self::FORMAT
            || ($payload['version'] ?? null) !== self::VERSION
            || ! is_array($payload['tables'] ?? null)
            || ! is_array($payload['migrations'] ?? null)
            || ! is_string($payload['created_at'] ?? null)) {
            throw new InvalidBackupException(__('This file is not a Foundrio backup.'));
        }

        foreach ($payload['tables'] as $table => $rows) {
            if (! is_string($table) || preg_match('/^[a-z0-9_]+$/', $table) !== 1 || ! is_array($rows)) {
                throw new InvalidBackupException(__('This file is not a Foundrio backup.'));
            }
        }

        /** @var array{format: string, version: int, kind: string, created_at: string, created_by: string|null, migrations: list<string>, tables: array<string, list<array<string, mixed>>>} $payload */
        return $payload;
    }

    /**
     * The display header (first line) of a stored backup.
     *
     * @return array<string, mixed>
     */
    private function header(string $name): array
    {
        $stream = $this->disk()->readStream($name);

        if (! is_resource($stream)) {
            return [];
        }

        $line = fgets($stream, 4096);
        fclose($stream);

        $header = is_string($line) ? json_decode(trim($line), true) : null;

        return is_array($header) ? $header : [];
    }

    /**
     * Application tables to back up, in name order.
     *
     * @return list<string>
     */
    private function tables(): array
    {
        $tables = array_filter(
            Schema::getTableListing(schemaQualified: false),
            fn (string $table): bool => ! in_array($table, self::EXCLUDED_TABLES, true) && ! str_starts_with($table, 'sqlite_'),
        );

        sort($tables);

        return array_values($tables);
    }

    /**
     * @return list<string>
     */
    private function migrations(): array
    {
        $migrations = DB::table('migrations')->pluck('migration')->map(fn ($migration): string => (string) $migration)->all();
        sort($migrations);

        return $migrations;
    }

    /**
     * Tables ordered so every table comes after the tables it references.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function dependencyOrder(array $tables): array
    {
        $dependencies = [];

        foreach ($tables as $table) {
            $dependencies[$table] = collect(Schema::getForeignKeys($table))
                ->pluck('foreign_table')
                ->filter(fn (string $foreign): bool => $foreign !== $table && in_array($foreign, $tables, true))
                ->unique()
                ->values()
                ->all();
        }

        $ordered = [];

        while ($dependencies !== []) {
            $ready = array_keys(array_filter($dependencies, fn (array $needs): bool => array_diff($needs, $ordered) === []));

            if ($ready === []) {
                throw new InvalidBackupException(__('The database has circular references and cannot be restored automatically.'));
            }

            sort($ready);

            foreach ($ready as $table) {
                $ordered[] = $table;
                unset($dependencies[$table]);
            }
        }

        return $ordered;
    }

    /**
     * @param  array{tables: array<string, array<mixed>>}  $payload
     */
    private function rowCount(array $payload): int
    {
        return array_sum(array_map('count', $payload['tables']));
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
