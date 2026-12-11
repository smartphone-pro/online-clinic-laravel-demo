<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * 患者が自分の予約を取り消す。開始前の「予約済み」だけが対象。
 * 取り消すと生成列 active_time_slot_id が NULL になり、同じ枠を他の人が予約できるようになる。
 */
class CancelReservation
{
    public function handle(Reservation $reservation): Reservation
    {
        $cancelled = DB::transaction(function () use ($reservation): Reservation {
            $locked = Reservation::query()
                ->with('timeSlot')
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            if (! $locked->isBooked()) {
                throw ValidationException::withMessages([
                    'reservation' => 'この予約はすでに取り消し済み、または診察済みのため取り消せません。',
                ]);
            }

            if ($locked->timeSlot->hasStarted()) {
                throw ValidationException::withMessages([
                    'reservation' => '開始時刻を過ぎた予約は取り消せません。',
                ]);
            }

            $locked->status = ReservationStatus::Cancelled;
            $locked->cancelled_at = now();
            $locked->save();

            return $locked;
        });

        Log::info('reservation.cancelled', [
            'reservation_id' => $cancelled->id,
            'patient_id' => $cancelled->patient_id,
        ]);

        return $cancelled;
    }
}
