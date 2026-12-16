<?php

namespace Database\Seeders;

use App\Models\CropTemplate;
use App\Models\Division;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $templates = json_decode(
            file_get_contents(database_path('seeders/data/crop_templates.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        foreach ($templates as $template) {
            CropTemplate::updateOrCreate(
                ['id' => $template['id']],
                ['name' => $template['name'], 'schedule' => $template['schedule']],
            );
        }

        Division::updateOrCreate(
            ['code' => 'CPD'],
            [
                'name' => 'Crop Protection Division',
                'description' => 'Crop Protection Division, DA-PhilRice',
                'is_active' => true,
            ],
        );
    }
}
