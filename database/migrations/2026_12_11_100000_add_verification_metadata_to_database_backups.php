<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('database_backups', function (Blueprint $table): void {
            $table->unsignedBigInteger('file_size_bytes')->nullable()->after('field_count');
            $table->timestamp('verified_at')->nullable()->after('file_size_bytes');
            $table->string('backup_type', 40)->default('scheduler_data')->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('database_backups', function (Blueprint $table): void {
            $table->dropColumn(['file_size_bytes', 'verified_at', 'backup_type']);
        });
    }
};
