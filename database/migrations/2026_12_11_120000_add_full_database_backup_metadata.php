<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('database_backups', function (Blueprint $table): void {
            $table->index(['backup_type', 'created_at'], 'database_backups_type_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('database_backups', function (Blueprint $table): void {
            $table->dropIndex('database_backups_type_created_idx');
        });
    }
};
