<?php

namespace App\Http\Controllers\Doctor;

use App\Actions\Consultations\CompleteConsultation;
use App\Enums\AccessAction;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Reservation;
use App\Models\User;
use App\Support\JapaneseDate;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 医師向け: 自分が担当する予約の一覧・詳細（問診の閲覧）・診察済みへの変更。
 */
class ReservationController extends Controller
{
    public function index(#[CurrentUser] User $doctor): Response
    {
        $reservations = Reservation::query()
            ->assignedTo($doctor)
            ->where('status', '!=', ReservationStatus::Cancelled->value)
            ->whereHas('timeSlot', fn ($query) => $query->where('starts_at', '>=', today()))
            ->with(['timeSlot', 'patient:id,name'])
            ->withExists('questionnaire')
            ->get()
            ->sortBy(fn (Reservation $reservation) => $reservation->timeSlot->starts_at)
            ->values();

        $days = $reservations
            ->groupBy(fn (Reservation $reservation) => $reservation->timeSlot->starts_at->toDateString())
            ->map(fn ($dayReservations) => [
                'date' => $dayReservations->first()->timeSlot->starts_at->toDateString(),
                'label' => JapaneseDate::day($dayReservations->first()->timeSlot->starts_at),
                'reservations' => $dayReservations->map(fn (Reservation $reservation) => [
                    'id' => $reservation->id,
                    'time' => JapaneseDate::timeRange($reservation->timeSlot->starts_at, $reservation->timeSlot->ends_at),
                    'patient' => $reservation->patient->name,
                    'status' => $reservation->status->value,
                    'status_label' => $reservation->status->label(),
                    'has_questionnaire' => (bool) $reservation->getAttribute('questionnaire_exists'),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('doctor/reservations/index', ['days' => $days]);
    }

    public function show(Request $request, Reservation $reservation, #[CurrentUser] User $doctor): Response
    {
        $reservation->load(['timeSlot', 'patient:id,name', 'questionnaire']);
        $questionnaire = $reservation->questionnaire;

        // 問診（要配慮個人情報）を表示するときは、誰がいつ見たかを記録する
        if ($questionnaire !== null) {
            AccessLog::record($doctor, AccessAction::QuestionnaireViewed, $reservation, $request->ip());
        }

        return Inertia::render('doctor/reservations/show', [
            'reservation' => [
                'id' => $reservation->id,
                'date' => JapaneseDate::fullDay($reservation->timeSlot->starts_at),
                'time' => JapaneseDate::timeRange($reservation->timeSlot->starts_at, $reservation->timeSlot->ends_at),
                'patient' => $reservation->patient->name,
                'status' => $reservation->status->value,
                'status_label' => $reservation->status->label(),
                'can_complete' => $reservation->isBooked() && $reservation->timeSlot->hasStarted(),
            ],
            // 画面に出す項目だけを明示的に渡す（モデルの toArray() には含めない設定）
            'questionnaire' => $questionnaire === null ? null : [
                'chief_complaint' => $questionnaire->chief_complaint,
                'symptom_onset' => $questionnaire->symptom_onset->label(),
                'allergies' => $questionnaire->allergies,
                'current_medications' => $questionnaire->current_medications,
                'is_pregnant' => match ($questionnaire->is_pregnant) {
                    true => 'はい',
                    false => 'いいえ',
                    null => '該当しない・回答なし',
                },
                'submitted_at' => $questionnaire->submitted_at->format('Y/m/d H:i'),
            ],
        ]);
    }

    public function complete(Request $request, Reservation $reservation, CompleteConsultation $complete, #[CurrentUser] User $doctor): RedirectResponse
    {
        $complete->handle($doctor, $reservation, $request->ip());

        Inertia::flash('toast', ['type' => 'success', 'message' => '診察済みにしました。']);

        return to_route('doctor.reservations.show', $reservation);
    }
}
