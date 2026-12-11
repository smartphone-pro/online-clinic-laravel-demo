<?php

namespace Database\Factories;

use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeSlot>
 */
class TimeSlotFactory extends Factory
{
    /**
     * 既定は「明日以降の30分枠」。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 7))
            ->setTime(fake()->numberBetween(9, 17), fake()->randomElement([0, 30]));

        return [
            'doctor_id' => User::factory()->doctor(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes(30),
        ];
    }

    public function startingAt(DateTimeInterface $startsAt): static
    {
        $startsAt = CarbonImmutable::instance($startsAt);

        return $this->state(fn (array $attributes) => [
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes(30),
        ]);
    }

    /**
     * 開始時刻を過ぎた枠。
     */
    public function past(): static
    {
        return $this->startingAt(now()->subDay()->setTime(10, 0));
    }
}
