<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER users_role_check_insert BEFORE INSERT ON users WHEN NEW.role NOT IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order') BEGIN SELECT RAISE(ABORT, 'Invalid user role'); END");
            DB::unprepared("CREATE TRIGGER users_role_check_update BEFORE UPDATE OF role ON users WHEN NEW.role NOT IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order') BEGIN SELECT RAISE(ABORT, 'Invalid user role'); END");

            return;
        }

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('super_admin', 'division_head', 'permanent', 'cos', 'job_order'))");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS users_role_check_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS users_role_check_update');

            return;
        }

        DB::statement('ALTER TABLE users DROP CHECK users_role_check');
    }
};
