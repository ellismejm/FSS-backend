<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS users_role_check_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS users_role_check_update');
        } else {
            DB::statement('ALTER TABLE users DROP CONSTRAINT users_role_check');
        }

        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);
        DB::table('users')->where('role', 'user')->update(['role' => 'permanent']);
        DB::table('users')->where('role', 'mobile')->update(['role' => 'job_order']);

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER users_role_check_insert BEFORE INSERT ON users WHEN NEW.role NOT IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order') BEGIN SELECT RAISE(ABORT, 'Invalid user role'); END");
            DB::unprepared("CREATE TRIGGER users_role_check_update BEFORE UPDATE OF role ON users WHEN NEW.role NOT IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order') BEGIN SELECT RAISE(ABORT, 'Invalid user role'); END");
        } else {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order'))");
        }

        Schema::table('field_setups', function (Blueprint $table) {
            $table->string('variety')->nullable()->after('field_name');
            $table->string('seed_class')->nullable()->after('variety');
            $table->string('study')->nullable()->after('sowing_date');
            $table->string('crop_maturity')->nullable()->after('study');
            $table->foreignId('field_worker_id')->nullable()->after('crop_maturity')->constrained('users')->nullOnDelete();
            $table->foreignId('field_supervisor_id')->nullable()->after('field_worker_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('field_setups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('field_supervisor_id');
            $table->dropConstrainedForeignId('field_worker_id');
            $table->dropColumn(['variety', 'seed_class', 'study', 'crop_maturity']);
        });
    }
};
