<?php

use App\Services\RiceCroppingSeason;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_setups', function (Blueprint $table) {
            $table->string('season', 10)->nullable()->after('sowing_date')->index();
            $table->unsignedSmallInteger('season_year')->nullable()->after('season')->index();
        });

        $seasonService = new RiceCroppingSeason();
        DB::table('field_setups')->select(['id', 'sowing_date'])->orderBy('id')->chunk(200, function ($fields) use ($seasonService): void {
            foreach ($fields as $field) {
                if (! $field->sowing_date) {
                    continue;
                }
                $season = $seasonService->fromDate($field->sowing_date);
                DB::table('field_setups')->where('id', $field->id)->update([
                    'season' => $season['season'],
                    'season_year' => $season['season_year'],
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('field_setups', function (Blueprint $table) {
            $table->dropIndex(['season']);
            $table->dropIndex(['season_year']);
            $table->dropColumn(['season', 'season_year']);
        });
    }
};
