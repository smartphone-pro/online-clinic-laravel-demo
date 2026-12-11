<?php

namespace Tests\Feature\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CancelReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_patient_can_cancel_their_upcoming_reservation(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs($reservation->patient)
            ->patch(route('reservations.cancel', $reservation))
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame(ReservationStatus::Cancelled, $reservation->status);
        $this->assertNotNull($reservation->cancelled_at);
        $this->assertTrue(TimeSlot::query()->available()->whereKey($reservation->time_slot_id)->exists());
    }

    public function test_another_patients_reservation_is_treated_as_not_found(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs(User::factory()->patient()->create())
            ->patch(route('reservations.cancel', $reservation))
            ->assertNotFound();

        $this->assertSame(ReservationStatus::Booked, $reservation->refresh()->status);
    }

    public function test_a_reservation_that_has_started_cannot_be_cancelled(): void
    {
        $reservation = Reservation::factory()->for(TimeSlot::factory()->past())->create();

        $this->actingAs($reservation->patient)
            ->patch(route('reservations.cancel', $reservation))
            ->assertSessionHasErrors(['reservation' => '開始時刻を過ぎた予約は取り消せません。']);

        $this->assertSame(ReservationStatus::Booked, $reservation->refresh()->status);
    }

    public function test_cancelled_or_completed_reservations_cannot_be_cancelled(): void
    {
        foreach ([Reservation::factory()->cancelled()->create(), Reservation::factory()->completed()->create()] as $reservation) {
            $this->actingAs($reservation->patient)
                ->patch(route('reservations.cancel', $reservation))
                ->assertSessionHasErrors('reservation');
        }
    }

    public function test_the_list_shows_only_the_patients_own_reservations(): void
    {
        $patient = User::factory()->patient()->create();
        $mine = Reservation::factory()->for($patient, 'patient')->create();
        Reservation::factory()->create(); // 他の患者の予約

        $this->actingAs($patient)
            ->get(route('reservations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reservations/index')
                ->has('reservations', 1)
                ->where('reservations.0.id', $mine->id)
                ->where('reservations.0.can_cancel', true)
                ->where('reservations.0.has_questionnaire', false));
    }

    public function test_upcoming_reservations_come_first_in_date_order(): void
    {
        $patient = User::factory()->patient()->create();
        $later = Reservation::factory()->for($patient, 'patient')
            ->for(TimeSlot::factory()->startingAt(today()->addDays(3)->setTime(10, 0)))->create();
        $sooner = Reservation::factory()->for($patient, 'patient')
            ->for(TimeSlot::factory()->startingAt(today()->addDays(1)->setTime(10, 0)))->create();
        $past = Reservation::factory()->for($patient, 'patient')->completed()
            ->for(TimeSlot::factory()->past())->create();

        $this->actingAs($patient)
            ->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.0.id', $sooner->id)
                ->where('reservations.1.id', $later->id)
                ->where('reservations.2.id', $past->id));
    }
}
