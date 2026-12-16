@extends('layouts.admin')

@section('title', 'Database & Backups')

@section('content')
<div class="database-page">
    <header class="database-header">
        <div>
            <span class="database-eyebrow">SYSTEM ADMINISTRATION</span>
            <h1>Database &amp; Backups</h1>
            <p>Monitor database storage and manage recovery points for FSS records.</p>
        </div>
        <div class="database-header-meta">
            <span class="database-live-dot"></span>
            <span>Administration tools</span>
        </div>
    </header>

    @if (session('status'))
        <div class="database-alert database-alert-success" role="status"><strong>Completed</strong><span>{{ session('status') }}</span></div>
    @endif
    @if (session('error'))
        <div class="database-alert database-alert-danger" role="alert"><strong>Action needs attention</strong><span>{{ session('error') }}</span></div>
    @endif
    @if ($errors->has('backup'))
        <div class="database-alert database-alert-danger" role="alert"><strong>Backup operation failed</strong><span>{{ $errors->first('backup') }}</span></div>
    @endif

    <section class="database-metrics" aria-label="Database and backup summary">
        <article class="database-metric">
            <span class="database-metric-symbol">DB</span>
            <div><span>Database driver</span><strong>{{ strtoupper($driver) }}</strong><small>{{ $database }}</small></div>
        </article>
        <article class="database-metric">
            <span class="database-metric-symbol">BK</span>
            <div><span>Stored backups</span><strong>{{ number_format($backupCount) }}</strong><small>{{ number_format($fullBackupCount) }} full database backups</small></div>
        </article>
        <article class="database-metric">
            <span class="database-metric-symbol">ST</span>
            <div><span>Backup storage used</span><strong>{{ number_format($backupBytes / 1048576, 2) }} <small>MB</small></strong><small>Private application storage</small></div>
        </article>
        <article class="database-metric">
            <span class="database-metric-symbol">FR</span>
            <div><span>Storage available</span><strong>{{ $freeBytes !== null ? number_format($freeBytes / 1073741824, 2) : '—' }} <small>GB</small></strong><small>{{ $totalBytes !== null ? 'Of '.number_format($totalBytes / 1073741824, 2).' GB total' : 'Capacity unavailable' }}</small></div>
        </article>
    </section>

    <section class="database-connection card">
        <div class="database-section-heading">
            <div><span class="database-eyebrow">ENVIRONMENT</span><h2>Database and storage details</h2><p>Configuration and backup storage information.</p></div>
            <span class="database-configured-pill"><span></span> Connection configured</span>
        </div>
        <div class="database-detail-grid">
            <div><span>Connection driver</span><strong>{{ $driver }}</strong></div>
            <div><span>Database name</span><strong>{{ $database }}</strong></div>
            <div><span>Latest backup</span><strong>{{ $latestBackup ? \App\Support\PhilippineDate::dateTime($latestBackup->created_at) : 'No backup yet' }}</strong></div>
            <div><span>Off-site storage</span><strong>{{ $offsiteEnabled ? 'Configured' : 'Not configured' }}</strong></div>
        </div>
    </section>

    <div class="database-section-heading database-backup-heading">
        <div><span class="database-eyebrow">BACKUP OPERATIONS</span><h2>Create a recovery point</h2><p>Choose the backup scope based on what you need to protect.</p></div>
    </div>
    <section class="database-create-grid">
        <article class="database-create-card">
            <div class="database-create-top"><span class="database-create-icon">01</span><span class="database-scope-label">SELECTIVE DATA</span></div>
            <h3>Scheduler-data backup</h3>
            <p>Protects schedule templates, template revisions, field setups, activity schedules, and activity completion status.</p>
            <ul><li>Does not replace user accounts or divisions</li><li>Does not replace audit history or app configuration</li><li>Creates a private JSON backup</li></ul>
            <form method="post" action="{{ route('admin.database.backups.store') }}" onsubmit="return confirm('Create a new scheduler-data backup now?')">
                @csrf
                <button type="submit" class="database-primary-button">Create scheduler backup</button>
            </form>
        </article>

        <article class="database-create-card database-create-card-featured">
            <div class="database-create-top"><span class="database-create-icon">02</span><span class="database-scope-label">COMPLETE DATABASE</span></div>
            <h3>Full database backup</h3>
            <p>Creates a compressed MySQL/MariaDB SQL dump containing all database tables and application records.</p>
            <ul><li>Includes users, divisions, field records, and audit logs</li><li>Stored privately with SHA-256 integrity verification</li><li>Creates a complete database recovery point</li></ul>
            @if ($fullBackupSupported)
                <form method="post" action="{{ route('admin.database.backups.full.store') }}" onsubmit="return confirm('Create a full database backup? This may take some time depending on database size.')">
                    @csrf
                    <button type="submit" class="database-primary-button">Create full database backup</button>
                </form>
            @else
                <div class="database-unavailable-note">Full SQL backup requires a MySQL or MariaDB connection.</div>
            @endif
        </article>
    </section>

    <aside class="database-retention-note">
        <strong>Backup schedule and retention</strong>
        <p>Scheduler-data backup: daily at 1:00 AM PHT. Full database backup: daily at 1:30 AM PHT when Laravel's scheduler is running. The system retains the latest {{ $retentionCount }} scheduled/manual full backups. Pre-restore safety backups are not automatically deleted.</p>
        @if (! $offsiteEnabled)
            <p class="database-warning-line">Off-site backup storage is not configured. Before production deployment, keep an encrypted copy in a separate approved storage location.</p>
        @endif
    </aside>

    <section class="card database-history-card">
        <div class="database-history-heading">
            <div><span class="database-eyebrow">RECOVERY POINTS</span><h2>Backup history</h2><p>Verify a backup before downloading or using it for recovery.</p></div>
            <span class="database-history-count">{{ number_format($backups->total()) }} records</span>
        </div>
        <div class="database-table-scroll">
            <table class="database-backup-table">
                <thead><tr><th>Created (PHT)</th><th>Created by</th><th>Backup type</th><th>Contents</th><th>File size</th><th>Integrity</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($backups as $backup)
                    @php($isFull = str_starts_with($backup->file_path, 'database-backups/full/'))
                    <tr>
                        <td data-label="Created (PHT)"><strong>{{ \App\Support\PhilippineDate::date($backup->created_at) }}</strong><small>{{ \App\Support\PhilippineDate::time($backup->created_at) }}</small></td>
                        <td data-label="Created by">{{ $backup->creator?->name ?? 'System / Unknown' }}</td>
                        <td data-label="Backup type"><span class="database-type-tag">{{ str($backup->backup_type ?? 'manual')->replace('_', ' ')->title() }}</span></td>
                        <td data-label="Contents">{{ $isFull ? 'Complete database' : number_format($backup->template_count).' templates · '.number_format($backup->field_count).' fields' }}</td>
                        <td data-label="File size">{{ $backup->file_size_bytes ? number_format($backup->file_size_bytes / 1048576, 2).' MB' : '—' }}</td>
                        <td data-label="Integrity">
                            @if ($backup->verified_at)
                                <span class="database-integrity database-integrity-good"><span></span> Verified</span>
                                <small>{{ \App\Support\PhilippineDate::dateTime($backup->verified_at) }}</small>
                            @else
                                <span class="database-integrity database-integrity-pending"><span></span> Not verified</span>
                            @endif
                        </td>
                        <td data-label="Actions">
                            <div class="database-row-actions">
                                <form method="post" action="{{ route('admin.database.backups.verify', $backup) }}">@csrf<button type="submit" class="database-action-button">Verify</button></form>
                                <a class="database-action-button" href="{{ route('admin.database.backups.download', $backup) }}">Download</a>
                                @if ($isFull && ! in_array($backup->backup_type, ['pre_full_restore']))
                                    <form method="post" action="{{ route('admin.database.backups.restore-full', $backup) }}" onsubmit="const phrase = prompt('This replaces the ENTIRE database, including accounts and audit history. Type RESTORE FULL DATABASE to proceed.'); if (phrase !== 'RESTORE FULL DATABASE') return false; this.confirmation.value = phrase; return confirm('A fresh safety dump will be created first. Continue with full database restoration?')">
                                        @csrf<input type="hidden" name="confirmation" value=""><button class="database-action-button database-action-danger" type="submit">Full restore</button>
                                    </form>
                                @elseif (! $isFull)
                                    <form method="post" action="{{ route('admin.database.backups.restore', $backup) }}" onsubmit="return confirm('This replaces schedule templates and field setups. A safety backup is created first. Continue?')">
                                        @csrf<button class="database-action-button database-action-danger" type="submit">Restore data</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="database-empty-state" colspan="7"><strong>No backups yet</strong><span>Create a scheduler-data or full database backup to establish your first recovery point.</span></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <footer class="database-history-footer"><span>Showing {{ $backups->firstItem() ?? 0 }}–{{ $backups->lastItem() ?? 0 }} of {{ number_format($backups->total()) }}</span>{{ $backups->links() }}</footer>
    </section>

    <aside class="database-safety-callout"><span class="database-safety-icon">!</span><div><strong>Important recovery and security reminder</strong><p>A backup stored on the same computer is not protection against device failure, theft, or ransomware. Keep encrypted off-site copies, restrict access to backup files, and periodically test restoration using a safe environment. Full database restoration replaces the entire database and may invalidate active sessions.</p></div></aside>
</div>
@endsection
