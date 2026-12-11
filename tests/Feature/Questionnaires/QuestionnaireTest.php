<?php

namespace Tests\Feature\Questionnaires;

use App\Enums\SymptomOnset;
use App\Models\Questionnaire;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuestionnaireTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function answers(array $overrides = []): array
    {
        return [
            'chief_complaint' => '（テスト）頭痛が続いています。',
            'symptom_onset' => SymptomOnset::Today->value,
            'allergies' => '',
            'current_medications' => '（テスト）鎮痛薬',
            'is_pregnant' => '0',
            ...$overrides,
        ];
    }

    public function test_the_owner_can_open_an_empty_questionnaire(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs($reservation->patient)
            ->get(route('reservations.questionnaire.edit', $reservation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('questionnaire/edit')
                ->where('reservation.id', $reservation->id)
                ->where('questionnaire', null)
                ->where('editable', true)
                ->has('onsetOptions', count(SymptomOnset::cases())));
    }

    public function test_the_owner_can_submit_and_the_free_text_is_encrypted_at_rest(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs($reservation->patient)
            ->put(route('reservations.questionnaire.update', $reservation), $this->answers())
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHasNoErrors();

        $questionnaire = Questionnaire::query()->sole();
        $this->assertSame('（テスト）頭痛が続いています。', $questionnaire->chief_complaint);
        $this->assertSame(SymptomOnset::Today, $questionnaire->symptom_onset);
        $this->assertNull($questionnaire->allergies);
        $this->assertFalse($questionnaire->is_pregnant);

        $raw = DB::table('questionnaires')->where('id', $questionnaire->id)->first(['chief_complaint', 'current_medications']);
        $this->assertStringNotContainsString('頭痛', (string) $raw?->chief_complaint);
        $this->assertStringNotContainsString('鎮痛薬', (string) $raw?->current_medications);
    }

    public function test_resubmitting_updates_the_same_questionnaire(): void
    {
        $reservation = Reservation::factory()->create();
        Questionnaire::factory()->for($reservation)->create();

        $this->actingAs($reservation->patient)
            ->put(route('reservations.questionnaire.update', $reservation), $this->answers(['chief_complaint' => '（テスト）修正後']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Questionnaire::query()->count());
        $this->assertSame('（テスト）修正後', Questionnaire::query()->sole()->chief_complaint);
    }

    public function test_answers_are_validated(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs($reservation->patient)
            ->put(route('reservations.questionnaire.update', $reservation), $this->answers([
                'chief_complaint' => '',
                'symptom_onset' => 'yesterday',
                'allergies' => str_repeat('あ', 501),
                'is_pregnant' => 'maybe',
            ]))
            ->assertSessionHasErrors([
                'chief_complaint' => '「今日はどうされましたか」を入力してください。',
                'symptom_onset' => '「症状はいつからですか」の選択肢が正しくありません。',
                'allergies' => '「アレルギー」は500文字以内で入力してください。',
                'is_pregnant' => '「妊娠の可能性」の選択肢が正しくありません。',
            ]);

        $this->assertSame(0, Questionnaire::query()->count());
    }

    public function test_free_text_is_not_kept_in_the_session_after_a_validation_error(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs($reservation->patient)
            ->put(route('reservations.questionnaire.update', $reservation), $this->answers([
                'chief_complaint' => '（テスト）セッションに残してはいけない内容',
                'symptom_onset' => '',
            ]))
            ->assertSessionHasErrors('symptom_onset')
            ->assertSessionMissing('_old_input.chief_complaint')
            ->assertSessionMissing('_old_input.current_medications');
    }

    public function test_another_patients_questionnaire_is_treated_as_not_found(): void
    {
        $reservation = Reservation::factory()->create();
        $stranger = User::factory()->patient()->create();

        $this->actingAs($stranger)
            ->get(route('reservations.questionnaire.edit', $reservation))
            ->assertNotFound();

        $this->actingAs($stranger)
            ->put(route('reservations.questionnaire.update', $reservation), $this->answers())
            ->assertNotFound();

        $this->assertSame(0, Questionnaire::query()->count());
    }

    public function test_doctors_cannot_use_the_patient_questionnaire_form(): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs(User::factory()->doctor()->create())
            ->put(route('reservations.questionnaire.update', $reservation), $this->answers())
            ->assertForbidden();
    }

    public function test_it_cannot_be_changed_after_the_consultation_has_started_or_ended(): void
    {
        $started = Reservation::factory()->for(TimeSlot::factory()->past())->create();
        $cancelled = Reservation::factory()->cancelled()->create();
        $completed = Reservation::factory()->completed()->create();

        foreach ([$started, $cancelled, $completed] as $reservation) {
            $this->actingAs($reservation->patient)
                ->put(route('reservations.questionnaire.update', $reservation), $this->answers())
                ->assertSessionHasErrors('reservation');
        }

        $this->assertSame(0, Questionnaire::query()->count());

        $this->actingAs($started->patient)
            ->get(route('reservations.questionnaire.edit', $started))
            ->assertInertia(fn (Assert $page) => $page->where('editable', false));
    }

    public function test_the_reservation_list_reflects_the_submission(): void
    {
        $reservation = Reservation::factory()->create();
        Questionnaire::factory()->for($reservation)->create();

        $this->actingAs($reservation->patient)
            ->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.0.has_questionnaire', true)
                ->where('reservations.0.can_edit_questionnaire', true));
    }
}
