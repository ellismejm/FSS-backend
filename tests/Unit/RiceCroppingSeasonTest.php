<?php

namespace Tests\Unit;

use App\Services\RiceCroppingSeason;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RiceCroppingSeasonTest extends TestCase
{
    #[DataProvider('seasonDates')]
    public function test_it_assigns_the_expected_philippine_rice_season(string $date, string $season, int $year): void
    {
        $result = app(RiceCroppingSeason::class)->fromDate($date);

        $this->assertSame($season, $result['season']);
        $this->assertSame($year, $result['season_year']);
        $this->assertSame($season.' Season '.$year, $result['label']);
    }

    public static function seasonDates(): array
    {
        return [
            'dry season begins in November and is named for ending year' => ['2026-11-01', 'Dry', 2027],
            'December belongs to next year dry season' => ['2026-12-07', 'Dry', 2027],
            'January belongs to current year dry season' => ['2027-01-15', 'Dry', 2027],
            'April ends dry season' => ['2027-04-30', 'Dry', 2027],
            'wet season begins in May' => ['2027-05-01', 'Wet', 2027],
            'October ends wet season' => ['2027-10-31', 'Wet', 2027],
        ];
    }
}
