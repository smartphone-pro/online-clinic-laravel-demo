<?php

namespace App\Actions\Questionnaires;

use App\Models\Questionnaire;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * 患者が予約に対する問診を提出（再提出で上書き）する。
 * 提出・修正できるのは、開始前の「予約済み」の予約だけ。
 */
class SubmitQuestionnaire
{
    /**
     * @param  array{chief_complaint: string, symptom_onset: string, allergies?: string|null, current_medications?: string|null, is_pregnant?: bool|null}  $answers
     */
    public function handle(Reservation $reservation, array $answers): Questionnaire
    {
        $questionnaire = DB::transaction(function () use ($reservation, $answers): Questionnaire {
            $locked = Reservation::query()->with('timeSlot')->lockForUpdate()->findOrFail($reservation->id);

            if (! $locked->isBooked() || $locked->timeSlot->hasStarted()) {
                throw ValidationException::withMessages([
                    'reservation' => '診察の開始後、または取り消し・診察済みの予約の問診は変更できません。',
                ]);
            }

            return $locked->questionnaire()->updateOrCreate([], [
                'chief_complaint' => $answers['chief_complaint'],
                'symptom_onset' => $answers['symptom_onset'],
                'allergies' => $answers['allergies'] ?? null,
                'current_medications' => $answers['current_medications'] ?? null,
                'is_pregnant' => $answers['is_pregnant'] ?? null,
                'submitted_at' => now(),
            ]);
        });

        // 内容は書かず、ID だけを残す
        Log::info('questionnaire.submitted', [
            'reservation_id' => $reservation->id,
            'questionnaire_id' => $questionnaire->id,
        ]);

        return $questionnaire;
    }
}
