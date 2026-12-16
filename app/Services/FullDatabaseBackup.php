<?php

namespace App\Services;

use App\Models\DatabaseBackup;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class FullDatabaseBackup
{
    public function create(User $actor, AuditLogger $audit, string $type = 'full_manual'): DatabaseBackup
    {
        $connection = config('database.default');
        if (! in_array($connection, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Full database dumps currently support MySQL and MariaDB connections only.');
        }

        $config = config("database.connections.{$connection}");
        $binary = config('backup.mysql_dump_binary', 'mysqldump');
        $args = [$binary, '--single-transaction', '--triggers', '--hex-blob', '--default-character-set=utf8mb4'];

        if (! empty($config['host'])) {
            array_push($args, '--host='.$config['host']);
        }
        if (! empty($config['port'])) {
            array_push($args, '--port='.$config['port']);
        }
        if (! empty($config['unix_socket'])) {
            array_push($args, '--socket='.$config['unix_socket']);
        }
        if (! empty($config['username'])) {
            array_push($args, '--user='.$config['username']);
        }
        $args[] = $config['database'];

        $process = new Process($args, base_path(), array_filter([
            'MYSQL_PWD' => $config['password'] ?? '',
        ], static fn ($value) => $value !== null));
        $process->setTimeout((int) config('backup.process_timeout', 1800));
        $process->run();

        if (! $process->isSuccessful() || $process->getOutput() === '') {
            throw new RuntimeException('MySQL dump failed: '.Str::limit($process->getErrorOutput(), 1000));
        }

        $compressed = gzencode($process->getOutput(), 6);
        if ($compressed === false) {
            throw new RuntimeException('The database dump could not be compressed.');
        }

        $id = (string) Str::uuid();
        $path = "database-backups/full/{$id}.sql.gz";
        if (! Storage::disk('local')->put($path, $compressed)) {
            throw new RuntimeException('The full database backup could not be saved to private storage.');
        }

        try {
            $backup = DatabaseBackup::create([
                'id' => $id,
                'created_by' => $actor->id,
                'file_path' => $path,
                'sha256' => hash('sha256', $compressed),
                'template_count' => 0,
                'field_count' => 0,
                'file_size_bytes' => strlen($compressed),
                'backup_type' => $type,
                'created_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        $audit->record('database.full_backup.created', 'database_backup', $id,
            'Created a full MySQL/MariaDB database backup.',
            $actor, ['database' => $config['database'], 'bytes' => strlen($compressed), 'backup_type' => $type]);

        $this->applyRetention();

        return $backup;
    }

    public function verify(DatabaseBackup $backup, User $actor, AuditLogger $audit): bool
    {
        $expected = "database-backups/full/{$backup->id}.sql.gz";
        $valid = $backup->file_path === $expected && Storage::disk('local')->exists($expected);

        if ($valid) {
            $bytes = Storage::disk('local')->get($expected);
            $sql = hash_equals($backup->sha256, hash('sha256', $bytes)) ? gzdecode($bytes) : false;
            $valid = is_string($sql) && str_contains($sql, 'CREATE TABLE') && str_contains($sql, 'INSERT INTO');
        }

        if ($valid) {
            $backup->forceFill(['verified_at' => now(), 'file_size_bytes' => Storage::disk('local')->size($expected)])->save();
        }

        $audit->record($valid ? 'database.full_backup.verified' : 'database.full_backup.verification_failed',
            'database_backup', $backup->id, $valid ? 'Verified full database backup checksum and gzip payload.' : 'Full database backup verification failed.',
            $actor, ['valid' => $valid]);

        return $valid;
    }

    public function restore(DatabaseBackup $backup, User $actor, AuditLogger $audit): void
    {
        $expected = "database-backups/full/{$backup->id}.sql.gz";
        if ($backup->backup_type === 'pre_full_restore' || $backup->file_path !== $expected || ! Storage::disk('local')->exists($expected)) {
            throw new RuntimeException('The selected full database backup is unavailable or is not restorable.');
        }

        $bytes = Storage::disk('local')->get($expected);
        if (! hash_equals($backup->sha256, hash('sha256', $bytes))) {
            throw new RuntimeException('The selected full database backup failed its SHA-256 integrity check.');
        }
        $sql = gzdecode($bytes);
        if (! is_string($sql) || ! str_contains($sql, 'CREATE TABLE')) {
            throw new RuntimeException('The selected file is not a valid compressed SQL dump.');
        }

        // Capture the current database before any destructive restore operation.
        $safety = $this->create($actor, $audit, 'pre_full_restore');
        $config = config('database.connections.'.config('database.default'));
        $binary = config('backup.mysql_binary', 'mysql');
        $args = [$binary];
        if (! empty($config['host'])) {
            array_push($args, '--host='.$config['host']);
        }
        if (! empty($config['port'])) {
            array_push($args, '--port='.$config['port']);
        }
        if (! empty($config['unix_socket'])) {
            array_push($args, '--socket='.$config['unix_socket']);
        }
        if (! empty($config['username'])) {
            array_push($args, '--user='.$config['username']);
        }
        $args[] = $config['database'];

        $process = new Process($args, base_path(), array_filter([
            'MYSQL_PWD' => $config['password'] ?? '',
        ], static fn ($value) => $value !== null));
        $process->setInput($sql);
        $process->setTimeout((int) config('backup.process_timeout', 1800));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Database restore failed. The pre-restore safety backup is '.$safety->id.'. '.Str::limit($process->getErrorOutput(), 1000));
        }

        $audit->record('database.full_backup.restored', 'database_backup', $backup->id,
            'Restored the complete database from a verified SQL backup.',
            $actor, ['safety_backup_id' => $safety->id, 'database' => $config['database']]);
    }

    public function applyRetention(): int
    {
        $keep = max(2, (int) config('backup.retention_count', 14));
        $query = DatabaseBackup::query()
            ->whereIn('backup_type', ['full_manual', 'full_scheduled'])
            ->orderByDesc('created_at');
        $excess = max(0, $query->count() - $keep);
        $records = $excess > 0 ? $query->limit($excess)->offset($keep)->get() : collect();

        $deleted = 0;
        foreach ($records as $record) {
            if (Storage::disk('local')->delete($record->file_path)) {
                $record->delete();
                $deleted++;
            }
        }

        return $deleted;
    }
}
