<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_setups', function (Blueprint $table) {
            $table->json('activity_schedule')->nullable()->after('activity_status');
        });
    }

    public function down(): void
    {
        Schema::table('field_setups', function (Blueprint $table) {
            $table->dropColumn('activity_schedule');
        });
    }
};
