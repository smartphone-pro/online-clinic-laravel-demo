<?php

namespace Tests\Feature\Doctor;

use App\Enums\AccessAction;
use App\Enums\ReservationStatus;
use App\Models\AccessLog;
use App\Models\Questionnaire;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class DoctorReservationTest extends TestCase
{
    use RefreshDatabase;

    private function reservationFor(User $doctor, ?TimeSlot $slot = null): Reservation
    {
        $slot ??= TimeSlot::factory()->for($doctor, 'doctor')->create();

        return Reservation::factory()->for($slot)->create();
    }

    public function test_the_list_shows_only_upcoming_non_cancelled_reservations_of_the_doctor(): void
    {
        $doctor = User::factory()->doctor()->create();
        $later = $this->reservationFor($doctor, TimeSlot::factory()->for($doctor, 'doctor')->startingAt(today()->addDays(2)->setTime(10, 0))->create());
        $sooner = $this->reservationFor($doctor, TimeSlot::factory()->for($doctor, 'doctor')->startingAt(today()->addDay()->setTime(14, 0))->create());
        Questionnaire::factory()->for($sooner)->create();

        Reservation::factory()->cancelled()->for(TimeSlot::factory()->for($doctor, 'doctor'))->create();
        Reservation::factory()->for(TimeSlot::factory()->for($doctor, 'doctor')->startingAt(today()->subDays(2)->setTime(10, 0)))->create();
        $this->reservationFor(User::factory()->doctor()->create()); // 他の医師の予約

        $this->actingAs($doctor)
            ->get(route('doctor.reservations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('doctor/reservations/index')
                ->has('days', 2)
                ->where('days.0.reservations.0.id', $sooner->id)
                ->where('days.0.reservations.0.has_questionnaire', true)
                ->where('days.1.reservations.0.id', $later->id)
                ->where('days.1.reservations.0.has_questionnaire', false));
    }

    public function test_patients_cannot_open_doctor_pages(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs($reservation->patient)->get(route('doctor.reservations.index'))->assertForbidden();
        $this->actingAs($reservation->patient)->get(route('doctor.reservations.show', $reservation))->assertForbidden();
    }

    public function test_viewing_a_questionnaire_is_recorded_without_its_content(): void
    {
        $doctor = User::factory()->doctor()->create();
        $reservation = $this->reservationFor($doctor);
        Questionnaire::factory()->for($reservation)->create(['chief_complaint' => '（テスト）めまいがします。']);

        $this->actingAs($doctor)
            ->get(route('doctor.reservations.show', $reservation), ['REMOTE_ADDR' => '203.0.113.10'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('doctor/reservations/show')
                ->where('reservation.id', $reservation->id)
                ->where('questionnaire.chief_complaint', '（テスト）めまいがします。'));

        $log = AccessLog::query()->sole();
        $this->assertSame($doctor->id, $log->actor_id);
        $this->assertSame(AccessAction::QuestionnaireViewed, $log->action);
        $this->assertSame('reservation', $log->subject_type);
        $this->assertSame($reservation->id, $log->subject_id);
        $this->assertSame('203.0.113.10', $log->ip_address);
        $this->assertStringNotContainsString('めまい', json_encode($log->getAttributes(), JSON_UNESCAPED_UNICODE) ?: '');
    }

    public function test_no_view_is_recorded_when_there_is_no_questionnaire(): void
    {
        $doctor = User::factory()->doctor()->create();
        $reservation = $this->reservationFor($doctor);

        $this->actingAs($doctor)
            ->get(route('doctor.reservations.show', $reservation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('questionnaire', null));

        $this->assertSame(0, AccessLog::query()->count());
    }

    public function test_another_doctors_reservation_is_treated_as_not_found(): void
    {
        $reservation = $this->reservationFor(User::factory()->doctor()->create());
        Questionnaire::factory()->for($reservation)->create();
        $otherDoctor = User::factory()->doctor()->create();

        $this->actingAs($otherDoctor)->get(route('doctor.reservations.show', $reservation))->assertNotFound();
        $this->actingAs($otherDoctor)->patch(route('doctor.reservations.complete', $reservation))->assertNotFound();

        $this->assertSame(0, AccessLog::query()->count());
        $this->assertSame(ReservationStatus::Booked, $reservation->refresh()->status);
    }

    public function test_the_doctor_can_complete_a_reservation_that_has_started(): void
    {
        $doctor = User::factory()->doctor()->create();
        $reservation = $this->reservationFor($doctor, TimeSlot::factory()->for($doctor, 'doctor')->past()->create());

        $this->actingAs($doctor)
            ->patch(route('doctor.reservations.complete', $reservation))
            ->assertRedirect(route('doctor.reservations.show', $reservation))
            ->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame(ReservationStatus::Completed, $reservation->status);
        $this->assertNotNull($reservation->completed_at);
        $this->assertSame(AccessAction::ConsultationCompleted, AccessLog::query()->sole()->action);
    }

    public function test_it_cannot_complete_before_the_start_or_twice(): void
    {
        $doctor = User::factory()->doctor()->create();
        $future = $this->reservationFor($doctor);
        $done = Reservation::factory()->completed()->for(TimeSlot::factory()->for($doctor, 'doctor')->past())->create();
        $cancelled = Reservation::factory()->cancelled()
            ->for(TimeSlot::factory()->for($doctor, 'doctor')->startingAt(today()->subDay()->setTime(11, 0)))->create(); // 同じ医師の枠は時刻をずらす

        $this->actingAs($doctor)
            ->patch(route('doctor.reservations.complete', $future))
            ->assertSessionHasErrors(['reservation' => '診察の開始時刻より前は「診察済み」にできません。']);

        foreach ([$done, $cancelled] as $reservation) {
            $this->actingAs($doctor)
                ->patch(route('doctor.reservations.complete', $reservation))
                ->assertSessionHasErrors('reservation');
        }

        $this->assertSame(ReservationStatus::Booked, $future->refresh()->status);
        $this->assertSame(0, AccessLog::query()->count());
    }

    public function test_access_logs_cannot_be_changed_or_deleted(): void
    {
        $doctor = User::factory()->doctor()->create();
        $log = AccessLog::record($doctor, AccessAction::QuestionnaireViewed, $this->reservationFor($doctor), null);

        try {
            $log->update(['action' => AccessAction::ConsultationCompleted]);
            $this->fail('更新できてしまった');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
