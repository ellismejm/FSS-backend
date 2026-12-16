<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SchedulerDataBackup;
use Illuminate\Console\Command;

class CreateSchedulerDataBackup extends Command
{
    protected $signature = 'fss:backup-scheduler-data';

    protected $description = 'Create a scheduled backup of FSS scheduler data';

    public function handle(SchedulerDataBackup $backupService, AuditLogger $auditLogger): int
    {
        $actor = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $actor) {
            $this->error('No active Super Admin account is available to own the scheduled backup.');

            return self::FAILURE;
        }

        try {
            $backup = $backupService->create($actor, $auditLogger, 'scheduled');
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Scheduled scheduler-data backup failed. Check the application log.');

            return self::FAILURE;
        }

        $this->info("Scheduler-data backup created: {$backup->id}");

        return self::SUCCESS;
    }
}
