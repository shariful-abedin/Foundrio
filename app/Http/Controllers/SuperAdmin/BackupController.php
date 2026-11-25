<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\RestoreBackupRequest;
use App\Http\Requests\SuperAdmin\UploadBackupRequest;
use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use App\Services\Backups\DatabaseBackupManager;
use App\Services\Backups\InvalidBackupException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Database backup and restore. Every route also needs a password confirmed
 * in the last 15 minutes (ConfirmRecentPassword). Backups are encrypted and
 * stored on a disk with no public URL; a backup is addressed by its
 * generated file name only, which the route pattern restricts.
 */
class BackupController extends Controller
{
    public function index(DatabaseBackupManager $backups): View
    {
        Gate::authorize('manage-backups');

        return view('super-admin.backups.index', [
            'backups' => $backups->list(),
            'history' => ActivityLog::query()->with('user')->where('event', 'like', 'backup.%')->latest('id')->limit(8)->get(),
            'maxUploadMegabytes' => intdiv(DatabaseBackupManager::MAX_UPLOAD_KILOBYTES, 1024),
            'confirmationPhrase' => RestoreBackupRequest::CONFIRMATION_PHRASE,
        ]);
    }

    public function store(Request $request, DatabaseBackupManager $backups): RedirectResponse
    {
        Gate::authorize('manage-backups');

        $backup = $backups->create($request->user());

        return to_route('super-admin.backups.index')->with('status', __('Backup :name created (:tables tables, :rows rows).', [
            'name' => $backup['name'],
            'tables' => $backup['tables'],
            'rows' => $backup['rows'],
        ]));
    }

    public function upload(UploadBackupRequest $request, DatabaseBackupManager $backups): RedirectResponse
    {
        try {
            $name = $backups->import($request->file('backup'), $request->user());
        } catch (InvalidBackupException $exception) {
            return to_route('super-admin.backups.index')->withErrors(['backup' => $exception->getMessage()]);
        }

        return to_route('super-admin.backups.index')->with('status', __('Backup uploaded and verified as :name.', ['name' => $name]));
    }

    public function download(string $backup, DatabaseBackupManager $backups, ActivityLogger $logger): StreamedResponse
    {
        Gate::authorize('manage-backups');

        abort_unless($backups->exists($backup), 404);

        $logger->log(AuditEvent::BackupDownloaded, 'Downloaded a database backup', properties: ['file' => $backup]);

        return Storage::disk(DatabaseBackupManager::DISK)->download($backup, $backup, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Replace the current data with the backup's, after a safety backup.
     */
    public function restore(RestoreBackupRequest $request, string $backup, DatabaseBackupManager $backups): RedirectResponse
    {
        abort_unless($backups->exists($backup), 404);

        try {
            $result = $backups->restore($backup, $request->user());
        } catch (InvalidBackupException $exception) {
            return to_route('super-admin.backups.index')->withErrors(['restore' => $exception->getMessage()]);
        }

        if (! $result['actor_kept']) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('admin.login')->withErrors(['email' => __('The database was restored. Your account is not part of the restored data, so you have been signed out.')]);
        }

        return to_route('super-admin.backups.index')->with('status', __('Restored :rows rows in :tables tables from :name. A safety backup of the previous data was saved as :safety.', [
            'rows' => $result['rows'],
            'tables' => $result['tables'],
            'name' => $backup,
            'safety' => $result['safety_backup'],
        ]));
    }

    public function destroy(Request $request, string $backup, DatabaseBackupManager $backups): RedirectResponse
    {
        Gate::authorize('manage-backups');

        $request->validate(['confirm_deletion' => ['accepted']], ['confirm_deletion.accepted' => __('Tick the box to confirm that you want to delete this backup.')]);

        abort_unless($backups->exists($backup), 404);

        $backups->delete($backup, $request->user());

        return to_route('super-admin.backups.index')->with('status', __('Backup :name deleted.', ['name' => $backup]));
    }
}
