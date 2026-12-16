<?php

namespace App\Services;

use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class SlotService
{
    /**
     * @return list<array{start: string, end: string, start_at: string, end_at: string}>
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

        if ($schedules->isEmpty()) {
            return [];
        }

        $booked = $doctor->appointments()
            ->whereNotNull('slot_lock')
            ->whereBetween('slot_lock', [$day->toDateTimeString(), $day->endOfDay()->toDateTimeString()])
            ->pluck('slot_lock')
            ->map(fn ($lock) => CarbonImmutable::parse($lock)->format('Y-m-d H:i:s'))
            ->flip()
            ->all();

        $now = CarbonImmutable::now();
        $slots = [];

        foreach ($schedules as $schedule) {
            $step = max(1, (int) $schedule->slot_minutes);
            $cursor = $day->setTimeFromTimeString($schedule->start_time);
            $end = $day->setTimeFromTimeString($schedule->end_time);

            while ($cursor->addMinutes($step)->lessThanOrEqualTo($end)) {
                $slotEnd = $cursor->addMinutes($step);
                $startAt = $cursor->format('Y-m-d H:i:s');

                if ($cursor->greaterThan($now) && ! isset($booked[$startAt])) {
                    $slots[] = [
                        'start' => $cursor->format('H:i'),
                        'end' => $slotEnd->format('H:i'),
                        'start_at' => $startAt,
                        'end_at' => $slotEnd->format('Y-m-d H:i:s'),
                    ];
                }

                $cursor = $slotEnd;
            }
        }

        return $slots;
    }
}
