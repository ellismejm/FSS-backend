<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('last_login_at')->nullable()->after('deactivated_at')->index();
            $table->string('last_login_channel', 20)->nullable()->after('last_login_at');
        });

        // Backfill the most recent successful web/mobile sign-in from immutable audit history.
        DB::table('audit_logs')
            ->whereIn('action', ['auth.login.succeeded', 'auth.api_login.succeeded'])
            ->whereNotNull('subject_id')
            ->orderBy('id')
            ->get(['subject_id', 'action', 'created_at', 'metadata'])
            ->groupBy('subject_id')
            ->each(function ($logs, $userId): void {
                $latest = $logs->sortByDesc('created_at')->first();
                $metadata = is_array($latest->metadata) ? $latest->metadata : json_decode($latest->metadata ?? '[]', true);
                DB::table('users')->where('id', $userId)->update([
                    'last_login_at' => $latest->created_at,
                    'last_login_channel' => $metadata['channel'] ?? ($latest->action === 'auth.api_login.succeeded' ? 'api' : 'web'),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['last_login_at']);
            $table->dropColumn(['last_login_at', 'last_login_channel']);
        });
    }
};
