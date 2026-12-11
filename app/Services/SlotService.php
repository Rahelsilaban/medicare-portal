<?php

namespace App\Services;

use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class SlotService
{
    /**
     * @return list<array{start: string, end: string, start_at: string}>
     */
    public function availableSlots(Doctor $doctor, CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->toDateString(), config('app.timezone'))->startOfDay();

        if (! $doctor->is_active) {
            return [];
        }

        $onLeave = $doctor->scheduleExceptions()
            ->whereDate('date', $day->toDateString())
            ->exists();

        if ($onLeave) {
            return [];
        }

        $schedules = $doctor->schedules()
            ->where('is_active', true)
            ->where('day_of_week', $day->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        $now = CarbonImmutable::now();
        $slots = [];

        foreach ($schedules as $schedule) {
            $step = max(1, (int) $schedule->slot_minutes);
            $cursor = $day->setTimeFromTimeString($schedule->start_time);
            $end = $day->setTimeFromTimeString($schedule->end_time);

            while ($cursor->addMinutes($step)->lessThanOrEqualTo($end)) {
                $slotEnd = $cursor->addMinutes($step);

                if ($cursor->greaterThan($now)) {
                    $slots[] = [
                        'start' => $cursor->format('H:i'),
                        'end' => $slotEnd->format('H:i'),
                        'start_at' => $cursor->format('Y-m-d H:i:s'),
                    ];
                }

                $cursor = $slotEnd;
            }
        }

        return $slots;
    }
}
