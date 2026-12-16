<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crop_templates', function (Blueprint $table): void {
            $table->unsignedInteger('current_version')->default(1)->after('schedule');
        });

        Schema::create('crop_template_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('template_id');
            $table->unsignedInteger('version');
            $table->string('name');
            $table->string('crop_establishment')->default('direct_seeded');
            $table->json('schedule');
            $table->text('change_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['template_id', 'version']);
            $table->foreign('template_id')->references('id')->on('crop_templates')->cascadeOnDelete();
        });

        Schema::table('field_setups', function (Blueprint $table): void {
            $table->unsignedInteger('crop_template_version')->nullable()->after('crop_id');
        });

        $now = now();
        foreach (DB::table('crop_templates')->get() as $template) {
            DB::table('crop_template_versions')->insert([
                'template_id' => $template->id,
                'version' => 1,
                'name' => $template->name,
                'crop_establishment' => $template->crop_establishment ?? 'direct_seeded',
                'schedule' => $template->schedule,
                'change_summary' => 'Initial version migrated from the existing schedule template.',
                'created_by' => null,
                'created_at' => $template->created_at ?? $now,
            ]);
        }

        DB::table('field_setups')->update(['crop_template_version' => 1]);
    }

    public function down(): void
    {
        Schema::table('field_setups', function (Blueprint $table): void {
            $table->dropColumn('crop_template_version');
        });
        Schema::dropIfExists('crop_template_versions');
        Schema::table('crop_templates', function (Blueprint $table): void {
            $table->dropColumn('current_version');
        });
    }
};
