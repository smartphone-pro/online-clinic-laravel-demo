<?php

namespace Tests\Feature\Reservations;

use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SlotListTest extends TestCase
{
    use RefreshDatabase;

    public function test_patients_see_only_future_slots_without_an_active_reservation(): void
    {
        $doctor = User::factory()->doctor()->create();
        $tomorrow = today()->addDay();

        $open = TimeSlot::factory()->for($doctor, 'doctor')->startingAt($tomorrow->setTime(10, 0))->create();
        $taken = TimeSlot::factory()->for($doctor, 'doctor')->startingAt($tomorrow->setTime(10, 30))->create();
        $reopened = TimeSlot::factory()->for($doctor, 'doctor')->startingAt($tomorrow->setTime(11, 0))->create();
        TimeSlot::factory()->for($doctor, 'doctor')->past()->create();

        Reservation::factory()->for($taken)->create();
        Reservation::factory()->for($reopened)->cancelled()->create();

        $this->actingAs(User::factory()->patient()->create())
            ->get(route('slots.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('slots/index')
                ->has('days', 1)
                ->has('days.0.doctors', 1)
                ->where('days.0.doctors.0.name', $doctor->name)
                ->where('days.0.doctors.0.slots', [
                    ['id' => $open->id, 'time' => '10:00'],
                    ['id' => $reopened->id, 'time' => '11:00'],
                ]));
    }

    public function test_doctors_cannot_open_the_patient_slot_list(): void
    {
        $this->actingAs(User::factory()->doctor()->create())
            ->get(route('slots.index'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('slots.index'))->assertRedirect(route('login'));
    }
}
