<?php

namespace App\Http\Controllers;

use App\Models\TimeSlot;
use App\Support\JapaneseDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 患者向け: 予約できる枠の一覧（今後7日間）。
 */
class SlotController extends Controller
{
    private const DAYS_AHEAD = 7;

    public function index(): Response
    {
        $slots = TimeSlot::query()
            ->available()
            ->where('starts_at', '<', today()->addDays(self::DAYS_AHEAD + 1))
            ->with('doctor:id,name')
            ->orderBy('starts_at')
            ->orderBy('doctor_id')
            ->get();

        return Inertia::render('slots/index', [
            'days' => $this->groupByDayAndDoctor($slots),
        ]);
    }

    /**
     * 画面で使う形（日付 → 医師 → 時刻）にまとめる。
     *
     * @param  Collection<int, TimeSlot>  $slots
     * @return array<int, array{date: string, label: string, doctors: array<int, array{id: int, name: string, slots: array<int, array{id: int, time: string}>}>}>
     */
    private function groupByDayAndDoctor(Collection $slots): array
    {
        return $slots
            ->groupBy(fn (TimeSlot $slot) => $slot->starts_at->toDateString())
            ->map(fn (Collection $daySlots, string $date) => [
                'date' => $date,
                'label' => JapaneseDate::day(CarbonImmutable::parse($date)),
                'doctors' => $daySlots
                    ->groupBy('doctor_id')
                    ->sortKeys() // 日によって医師の並びが変わらないように
                    ->map(fn (Collection $doctorSlots) => [
                        'id' => $doctorSlots->first()->doctor->id,
                        'name' => $doctorSlots->first()->doctor->name,
                        'slots' => $doctorSlots
                            ->map(fn (TimeSlot $slot) => ['id' => $slot->id, 'time' => $slot->starts_at->format('H:i')])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
