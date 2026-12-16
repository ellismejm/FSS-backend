<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FullDatabaseBackup;
use Illuminate\Console\Command;

class CreateFullDatabaseBackup extends Command
{
    protected $signature = 'fss:backup-full-database';

    protected $description = 'Create a complete MySQL/MariaDB database dump';

    public function handle(FullDatabaseBackup $service, AuditLogger $audit): int
    {
        $actor = User::query()->where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->orderBy('id')->first();
        if (! $actor) {
            $this->error('No active Super Admin is available for scheduled backup attribution.');

            return self::FAILURE;
        }

        try {
            $backup = $service->create($actor, $audit, 'full_scheduled');
            $this->info("Full database backup created: {$backup->id}");

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Full database backup failed. Check the application log.');

            return self::FAILURE;
        }
    }
}
