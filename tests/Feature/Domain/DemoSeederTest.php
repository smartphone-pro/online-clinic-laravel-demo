<?php

namespace Tests\Feature\Domain;

use App\Enums\ReservationStatus;
use App\Enums\Role;
use App\Models\Questionnaire;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_and_reservations_are_created(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(Role::Doctor, User::where('email', 'doctor1@example.com')->firstOrFail()->role);
        $this->assertSame(Role::Patient, User::where('email', 'patient1@example.com')->firstOrFail()->role);

        $this->assertSame(1, Reservation::where('status', ReservationStatus::Completed)->count());
        $this->assertSame(1, Reservation::where('status', ReservationStatus::Cancelled)->count());
        $this->assertSame(3, Reservation::query()->where('status', ReservationStatus::Booked)->count());
    }

    public function test_questionnaire_free_text_is_encrypted_at_rest(): void
    {
        $this->seed(DemoSeeder::class);

        $questionnaire = Questionnaire::query()->firstOrFail();
        $raw = DB::table('questionnaires')->where('id', $questionnaire->id)->value('chief_complaint');

        $this->assertStringStartsWith('（デモ）', $questionnaire->chief_complaint);
        $this->assertIsString($raw);
        $this->assertStringNotContainsString('デモ', $raw);
        $this->assertArrayNotHasKey('chief_complaint', $questionnaire->toArray());
    }
}
