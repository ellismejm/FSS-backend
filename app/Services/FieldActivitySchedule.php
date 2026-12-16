<?php

namespace App\Services;

use App\Models\CropTemplate;
use Carbon\CarbonImmutable;

class FieldActivitySchedule
{
    /**
     * Build a field-specific snapshot. Template records are never modified.
     *
     * @return array<int, array{das: int, activity: string, scheduled_date: string}>
     */
    public function build(CropTemplate $template, string $establishmentDate): array
    {
        $baseDate = CarbonImmutable::parse($establishmentDate)->startOfDay();

        return collect($template->schedule ?? [])
            ->map(function (array $item) use ($baseDate): array {
                $das = (int) $item['das'];

                return [
                    'das' => $das,
                    'activity' => (string) $item['activity'],
                    'scheduled_date' => $baseDate->addDays($das)->toDateString(),
                ];
            })
            ->values()
            ->all();
    }
}
