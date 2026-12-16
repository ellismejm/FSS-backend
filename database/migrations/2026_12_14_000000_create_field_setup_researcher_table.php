<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_setup_researcher', function (Blueprint $table) {
            $table->id();
            $table->string('field_setup_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->foreign('field_setup_id')->references('id')->on('field_setups')->cascadeOnDelete();
            $table->unique(['field_setup_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_setup_researcher');
    }
};
