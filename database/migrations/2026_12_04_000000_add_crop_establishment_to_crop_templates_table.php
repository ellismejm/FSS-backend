<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('crop_templates', function (Blueprint $table) {
            $table->string('crop_establishment', 20)->default('direct_seeded')->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crop_templates', function (Blueprint $table) {
            $table->dropColumn('crop_establishment');
        });
    }
};
