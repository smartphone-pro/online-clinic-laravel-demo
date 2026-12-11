<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_patients_are_sent_to_their_reservations(): void
    {
        $this->actingAs(User::factory()->patient()->create());

        $this->get(route('dashboard'))->assertRedirect(route('reservations.index'));
    }

    public function test_doctors_are_sent_to_their_assigned_reservations(): void
    {
        $this->actingAs(User::factory()->doctor()->create());

        $this->get(route('dashboard'))->assertRedirect(route('doctor.reservations.index'));
    }
}
