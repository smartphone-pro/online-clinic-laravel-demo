<?php

namespace App\Http\Controllers;

use App\Actions\Reservations\BookReservation;
use App\Actions\Reservations\CancelReservation;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use App\Models\User;
use App\Support\JapaneseDate;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 患者向け: 自分の予約の一覧・予約・取り消し。
 * 処理の本体は Action に置き、コントローラーは入出力の変換だけを行う。
 */
class ReservationController extends Controller
{
    public function index(#[CurrentUser] User $patient): Response
    {
        $reservations = $patient->reservations()
            ->with('timeSlot.doctor:id,name')
            ->withExists('questionnaire')
            ->get();

        // これからの予約（予約済み・開始前）を日時の近い順に上へ、それ以外（診察済み・取消・過去）を新しい順に下へ
        [$upcoming, $others] = $reservations->partition(
            fn (Reservation $reservation) => $reservation->isBooked() && ! $reservation->timeSlot->hasStarted()
        );
        $reservations = $upcoming->sortBy(fn (Reservation $reservation) => $reservation->timeSlot->starts_at)
            ->concat($others->sortByDesc(fn (Reservation $reservation) => $reservation->timeSlot->starts_at))
            ->values();

        return Inertia::render('reservations/index', [
            'reservations' => $reservations->map(fn (Reservation $reservation) => [
                'id' => $reservation->id,
                'date' => JapaneseDate::fullDay($reservation->timeSlot->starts_at),
                'time' => JapaneseDate::timeRange($reservation->timeSlot->starts_at, $reservation->timeSlot->ends_at),
                'doctor' => $reservation->timeSlot->doctor->name,
                'status' => $reservation->status->value,
                'status_label' => $reservation->status->label(),
                'has_questionnaire' => (bool) $reservation->getAttribute('questionnaire_exists'),
                'can_cancel' => $reservation->isBooked() && ! $reservation->timeSlot->hasStarted(),
                'can_edit_questionnaire' => $reservation->isBooked() && ! $reservation->timeSlot->hasStarted(),
            ])->all(),
        ]);
    }

    public function store(StoreReservationRequest $request, BookReservation $book, #[CurrentUser] User $patient): RedirectResponse
    {
        $book->handle($patient, $request->integer('time_slot_id'));

        Inertia::flash('toast', ['type' => 'success', 'message' => '予約しました。']);

        return to_route('reservations.index');
    }

    public function cancel(Reservation $reservation, CancelReservation $cancel): RedirectResponse
    {
        $cancel->handle($reservation);

        Inertia::flash('toast', ['type' => 'success', 'message' => '予約を取り消しました。']);

        return to_route('reservations.index');
    }
}
