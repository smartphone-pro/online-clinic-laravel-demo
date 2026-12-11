<?php

namespace Tests\Feature\Domain;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\TimeSlot;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 二重予約を DB の制約（生成列 active_time_slot_id の UNIQUE）でも防げていることを確認する。
 * アプリ側のチェックをすり抜けた場合の最後の砦なので、モデルを直接保存して検証する。
 */
class ReservationSlotConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_active_reservations_cannot_share_a_slot(): void
    {
        $slot = TimeSlot::factory()->create();
        Reservation::factory()->for($slot)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Reservation::factory()->for($slot)->create();
    }

    public function test_a_completed_reservation_still_occupies_the_slot(): void
    {
        $slot = TimeSlot::factory()->create();
        Reservation::factory()->for($slot)->completed()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Reservation::factory()->for($slot)->create();
    }

    public function test_a_cancelled_slot_can_be_booked_again(): void
    {
        $slot = TimeSlot::factory()->create();
        Reservation::factory()->for($slot)->cancelled()->create();
        Reservation::factory()->for($slot)->cancelled()->create();

        $booked = Reservation::factory()->for($slot)->create();

        $this->assertSame(ReservationStatus::Booked, $booked->status);
        $this->assertSame(3, $slot->reservations()->count());
        $this->assertSame($booked->id, $slot->activeReservation()->value('id'));
    }

    public function test_cancelling_releases_the_slot_through_the_generated_column(): void
    {
        $slot = TimeSlot::factory()->create();
        $reservation = Reservation::factory()->for($slot)->create();
        $this->assertSame($slot->id, $reservation->fresh()?->active_time_slot_id);

        $reservation->status = ReservationStatus::Cancelled;
        $reservation->save();

        $this->assertNull($reservation->fresh()?->active_time_slot_id);
        $this->assertTrue(TimeSlot::query()->available()->whereKey($slot->id)->exists());
    }
}
