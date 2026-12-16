<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CropTemplate;
use App\Models\DatabaseBackup;
use App\Models\FieldSetup;
use App\Services\AuditLogger;
use App\Services\FullDatabaseBackup;
use App\Services\SchedulerDataBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    public function index(): View
    {
        $backupRoot = storage_path('app/private');
        $freeBytes = @disk_free_space($backupRoot);
        $totalBytes = @disk_total_space($backupRoot);
        $backupBytes = 0;
        foreach (Storage::disk('local')->allFiles('database-backups') as $file) {
            $backupBytes += Storage::disk('local')->size($file);
        }

        return view('admin.database.index', [
            'backups' => DatabaseBackup::query()->with('creator')->orderByDesc('created_at')->paginate(20),
            'driver' => config('database.default'),
            'database' => config('database.connections.'.config('database.default').'.database'),
            'templateCount' => CropTemplate::count(),
            'fieldCount' => FieldSetup::count(),
            'backupCount' => DatabaseBackup::count(),
            'backupBytes' => $backupBytes,
            'freeBytes' => $freeBytes === false ? null : (int) $freeBytes,
            'totalBytes' => $totalBytes === false ? null : (int) $totalBytes,
            'latestBackup' => DatabaseBackup::query()->latest('created_at')->first(),
            'fullBackupSupported' => in_array(config('database.default'), ['mysql', 'mariadb'], true),
            'offsiteEnabled' => (bool) config('backup.offsite_enabled'),
            'retentionCount' => max(2, (int) config('backup.retention_count', 14)),
            'fullBackupCount' => DatabaseBackup::query()->whereIn('backup_type', ['full_manual', 'full_scheduled'])->count(),
        ]);
    }

    public function store(Request $request, SchedulerDataBackup $service, AuditLogger $audit): RedirectResponse
    {
        $backup = $service->create($request->user(), $audit, 'manual');

        return redirect()->route('admin.database.index')->with('status', "Scheduler-data backup created ({$backup->id}).");
    }

    public function storeFull(Request $request, FullDatabaseBackup $service, AuditLogger $audit): RedirectResponse
    {
        $backup = $service->create($request->user(), $audit, 'full_manual');

        return redirect()->route('admin.database.index')->with('status', "Full database backup created ({$backup->id}).");
    }

    public function verify(DatabaseBackup $backup, Request $request, SchedulerDataBackup $scheduler, FullDatabaseBackup $full): RedirectResponse
    {
        $valid = str_starts_with($backup->file_path, 'database-backups/full/')
            ? $full->verify($backup, $request->user(), app(AuditLogger::class))
            : $scheduler->verify($backup, $request->user(), app(AuditLogger::class));

        return redirect()->route('admin.database.index')->with(
            $valid ? 'status' : 'error',
            $valid ? 'Backup integrity verified successfully.' : 'Backup verification failed. Do not restore this file.',
        );
    }

    public function download(DatabaseBackup $backup): StreamedResponse
    {
        abort_unless(
            in_array($backup->file_path, ["database-backups/{$backup->id}.json", "database-backups/full/{$backup->id}.sql.gz"], true)
                && Storage::disk('local')->exists($backup->file_path),
            404,
        );

        $extension = str_ends_with($backup->file_path, '.sql.gz') ? 'sql.gz' : 'json';

        return Storage::disk('local')->download(
            $backup->file_path,
            "fss-backup-{$backup->id}.{$extension}",
            ['Cache-Control' => 'private, no-store'],
        );
    }

    public function restoreScheduler(Request $request, DatabaseBackup $backup, SchedulerDataBackup $service, AuditLogger $audit): RedirectResponse
    {
        $service->create($request->user(), $audit, 'pre_restore');
        $service->restore($backup, $request->user(), $audit);

        return redirect()->route('admin.database.index')->with('status', 'Scheduler data restored from backup.');
    }

    public function restoreFull(Request $request, DatabaseBackup $backup, FullDatabaseBackup $service, AuditLogger $audit): RedirectResponse
    {
        abort_unless(str_starts_with($backup->file_path, 'database-backups/full/'), 404);
        abort_unless($request->string('confirmation')->toString() === 'RESTORE FULL DATABASE', 422, 'Type RESTORE FULL DATABASE to confirm.');
        if (! $service->verify($backup, $request->user(), $audit)) {
            return redirect()->route('admin.database.index')->with('error', 'Full database backup failed verification. Restore was cancelled.');
        }
        $service->restore($backup, $request->user(), $audit);

        return redirect()->route('admin.database.index')->with('status', 'Full database restore completed. Please sign in again if your session was invalidated.');
    }
}
