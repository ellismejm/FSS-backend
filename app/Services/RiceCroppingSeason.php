<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class RiceCroppingSeason
{
    /**
     * Philippine rice cropping convention:
     * Dry season: November-April (labelled by the year in which it ends).
     * Wet season: May-October (labelled by the calendar year).
     *
     * @return array{season: string, season_year: int, label: string}
     */
    public function fromDate(string|CarbonInterface $date): array
    {
        $date = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->setTimezone('Asia/Manila')
            : CarbonImmutable::parse($date, 'Asia/Manila');
        $month = $date->month;
        $isDry = $month >= 11 || $month <= 4;
        $year = $month >= 11 ? $date->year + 1 : $date->year;
        $season = $isDry ? 'Dry' : 'Wet';

        return [
            'season' => $season,
            'season_year' => $year,
            'label' => $season.' Season '.$year,
        ];
    }

    /** @return array{season: string, season_year: int, label: string} */
    public function current(?CarbonInterface $date = null): array
    {
        return $this->fromDate($date ?? CarbonImmutable::now('Asia/Manila'));
    }
}
