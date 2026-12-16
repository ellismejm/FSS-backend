<?php

namespace Tests\Unit;

use App\Support\PhilippineDate;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PhilippineDateTest extends TestCase
{
    public function test_date_only_values_are_rendered_as_philippine_calendar_dates(): void
    {
        $this->assertSame('11 December 2026', PhilippineDate::date('2026-12-11'));
        $this->assertSame('11 December 2026, Friday', PhilippineDate::dateWithWeekday('2026-12-11'));
        $this->assertSame('11/12/2026', PhilippineDate::numericDate('2026-12-11'));
    }

    public function test_utc_database_timestamps_are_converted_to_philippine_time(): void
    {
        $this->assertSame(
            '11 December 2026, 9:30 AM',
            PhilippineDate::dateTime('2026-12-11 01:30:00'),
        );
    }

    public function test_carbon_timestamps_are_converted_to_philippine_time(): void
    {
        $utc = CarbonImmutable::parse('2026-12-11 01:30:00', 'UTC');

        $this->assertSame('11 December 2026, 9:30 AM', PhilippineDate::dateTime($utc));
    }

    public function test_null_dates_have_a_safe_display_value(): void
    {
        $this->assertSame('—', PhilippineDate::date(null));
        $this->assertSame('', PhilippineDate::numericDate(null));
    }

    public function test_application_keeps_utc_storage_and_philippine_display_locale(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('en_PH', config('app.locale'));
        $this->assertSame('Asia/Manila', CarbonImmutable::now('Asia/Manila')->timezoneName);
    }
}
