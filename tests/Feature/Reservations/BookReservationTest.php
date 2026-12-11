<?php

namespace Tests\Feature\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_patient_can_book_an_open_slot(): void
    {
        $patient = User::factory()->patient()->create();
        $slot = TimeSlot::factory()->create();

        $this->actingAs($patient)
            ->post(route('reservations.store'), ['time_slot_id' => $slot->id])
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHasNoErrors();

        $reservation = Reservation::query()->sole();
        $this->assertSame($patient->id, $reservation->patient_id);
        $this->assertSame($slot->id, $reservation->time_slot_id);
        $this->assertSame(ReservationStatus::Booked, $reservation->status);
    }

    public function test_a_slot_that_is_already_booked_is_rejected(): void
    {
        $slot = TimeSlot::factory()->create();
        Reservation::factory()->for($slot)->create();

        $this->actingAs(User::factory()->patient()->create())
            ->post(route('reservations.store'), ['time_slot_id' => $slot->id])
            ->assertSessionHasErrors(['time_slot_id' => 'この枠はすでに予約されています。別の枠をお選びください。']);

        $this->assertSame(1, Reservation::query()->count());
    }

    public function test_a_cancelled_slot_can_be_booked_by_someone_else(): void
    {
        $slot = TimeSlot::factory()->create();
        Reservation::factory()->for($slot)->cancelled()->create();

        $this->actingAs(User::factory()->patient()->create())
            ->post(route('reservations.store'), ['time_slot_id' => $slot->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Reservation::query()->active()->count());
    }

    public function test_a_slot_that_has_started_is_rejected(): void
    {
        $slot = TimeSlot::factory()->past()->create();

        $this->actingAs(User::factory()->patient()->create())
            ->post(route('reservations.store'), ['time_slot_id' => $slot->id])
            ->assertSessionHasErrors(['time_slot_id' => '開始時刻を過ぎた枠は予約できません。']);

        $this->assertSame(0, Reservation::query()->count());
    }

    public function test_a_patient_cannot_hold_two_reservations_at_the_same_time(): void
    {
        $patient = User::factory()->patient()->create();
        $startsAt = today()->addDays(2)->setTime(10, 0);
        $first = TimeSlot::factory()->startingAt($startsAt)->create();
        $second = TimeSlot::factory()->startingAt($startsAt)->create(); // 別の医師の同時刻枠
        Reservation::factory()->for($first)->for($patient, 'patient')->create();

        $this->actingAs($patient)
            ->post(route('reservations.store'), ['time_slot_id' => $second->id])
            ->assertSessionHasErrors(['time_slot_id' => '同じ時間帯に別の予約があります。']);
    }

    public function test_the_request_is_validated(): void
    {
        $this->actingAs(User::factory()->patient()->create())
            ->post(route('reservations.store'), ['time_slot_id' => 999999])
            ->assertSessionHasErrors(['time_slot_id' => '指定された枠が見つかりません。']);

        $this->post(route('reservations.store'), [])
            ->assertSessionHasErrors(['time_slot_id' => '予約する枠を選んでください。']);
    }

    public function test_doctors_cannot_book(): void
    {
        $slot = TimeSlot::factory()->create();

        $this->actingAs(User::factory()->doctor()->create())
            ->post(route('reservations.store'), ['time_slot_id' => $slot->id])
            ->assertForbidden();

        $this->assertSame(0, Reservation::query()->count());
    }
}
