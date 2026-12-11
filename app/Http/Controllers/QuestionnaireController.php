<?php

namespace App\Http\Controllers;

use App\Actions\Questionnaires\SubmitQuestionnaire;
use App\Enums\SymptomOnset;
use App\Http\Requests\UpsertQuestionnaireRequest;
use App\Models\Reservation;
use App\Support\JapaneseDate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 患者向け: 予約に対する問診の入力・修正。
 */
class QuestionnaireController extends Controller
{
    public function edit(Reservation $reservation): Response
    {
        $reservation->load(['timeSlot.doctor:id,name', 'questionnaire']);
        $questionnaire = $reservation->questionnaire;

        return Inertia::render('questionnaire/edit', [
            'reservation' => [
                'id' => $reservation->id,
                'date' => JapaneseDate::fullDay($reservation->timeSlot->starts_at),
                'time' => JapaneseDate::timeRange($reservation->timeSlot->starts_at, $reservation->timeSlot->ends_at),
                'doctor' => $reservation->timeSlot->doctor->name,
            ],
            // 問診はモデルの toArray() に含めない設定なので、画面に出す項目をここで明示する
            'questionnaire' => $questionnaire === null ? null : [
                'chief_complaint' => $questionnaire->chief_complaint,
                'symptom_onset' => $questionnaire->symptom_onset->value,
                'allergies' => $questionnaire->allergies,
                'current_medications' => $questionnaire->current_medications,
                'is_pregnant' => $questionnaire->is_pregnant,
                'submitted_at' => $questionnaire->submitted_at->format('Y/m/d H:i'),
            ],
            'editable' => $reservation->isBooked() && ! $reservation->timeSlot->hasStarted(),
            'onsetOptions' => array_map(
                fn (SymptomOnset $onset) => ['value' => $onset->value, 'label' => $onset->label()],
                SymptomOnset::cases(),
            ),
        ]);
    }

    public function update(UpsertQuestionnaireRequest $request, Reservation $reservation, SubmitQuestionnaire $submit): RedirectResponse
    {
        /** @var array{chief_complaint: string, symptom_onset: string, allergies?: string|null, current_medications?: string|null, is_pregnant?: bool|null} $answers */
        $answers = $request->validated();
        $submit->handle($reservation, $answers);

        Inertia::flash('toast', ['type' => 'success', 'message' => '問診を送信しました。']);

        return to_route('reservations.index');
    }
}
