<?php

namespace Tests\Unit;

use App\Models\CropTemplate;
use App\Services\FieldActivitySchedule;
use Tests\TestCase;

class FieldActivityScheduleTest extends TestCase
{
    public function test_it_calculates_every_activity_from_the_field_establishment_date_including_negative_offsets(): void
    {
        $template = new CropTemplate([
            'name' => 'Transplanted template',
            'crop_establishment' => 'transplanted',
            'schedule' => [
                ['das' => -7, 'activity' => 'Land preparation'],
                ['das' => 0, 'activity' => 'Transplanting'],
                ['das' => 14, 'activity' => 'Monitoring'],
            ],
        ]);

        $schedule = app(FieldActivitySchedule::class)->build($template, '2026-12-10');

        $this->assertSame([
            ['das' => -7, 'activity' => 'Land preparation', 'scheduled_date' => '2026-12-03'],
            ['das' => 0, 'activity' => 'Transplanting', 'scheduled_date' => '2026-12-10'],
            ['das' => 14, 'activity' => 'Monitoring', 'scheduled_date' => '2026-12-24'],
        ], $schedule);

        $this->assertSame('transplanted', $template->crop_establishment);
    }
}
