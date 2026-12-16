<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('code', 30)->nullable()->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('division_id')->nullable()->after('role')->constrained('divisions')->nullOnDelete();
            $table->index(['division_id', 'role']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER users_role_check_insert BEFORE INSERT ON users WHEN NEW.role NOT IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order') BEGIN SELECT RAISE(ABORT, 'Invalid user role'); END");
            DB::unprepared("CREATE TRIGGER users_role_check_update BEFORE UPDATE OF role ON users WHEN NEW.role NOT IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order') BEGIN SELECT RAISE(ABORT, 'Invalid user role'); END");
        }
    }
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['division_id', 'role']);
            $table->dropConstrainedForeignId('division_id');
        });
        Schema::dropIfExists('divisions');
    }
};
