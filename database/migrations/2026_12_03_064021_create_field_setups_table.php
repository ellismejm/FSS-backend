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
        Schema::create('field_setups', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field_name');
            $table->string('researcher_name')->nullable();
            $table->string('block')->nullable();
            $table->string('plot')->nullable();
            $table->string('crop_establishment');
            $table->string('crop_id');
            $table->decimal('area', 10, 3)->nullable();
            $table->dateTime('sowing_date');
            $table->string('project_code')->nullable();
            $table->json('activity_status')->default('{}');
            $table->timestamps();

            $table->foreign('crop_id')->references('id')->on('crop_templates')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('field_setups');
    }
};
