<?php

namespace App\Actions\Consultations;

use App\Enums\AccessAction;
use App\Enums\ReservationStatus;
use App\Models\AccessLog;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 担当医が予約を「診察済み」にする。開始時刻を過ぎた「予約済み」だけが対象。
 * 操作はアクセス記録に残す。
 */
class CompleteConsultation
{
    public function handle(User $doctor, Reservation $reservation, ?string $ipAddress): Reservation
    {
        return DB::transaction(function () use ($doctor, $reservation, $ipAddress): Reservation {
            $locked = Reservation::query()->with('timeSlot')->lockForUpdate()->findOrFail($reservation->id);

            if (! $locked->isBooked()) {
                throw ValidationException::withMessages([
                    'reservation' => 'この予約は取り消し済み、またはすでに診察済みです。',
                ]);
            }

            if (! $locked->timeSlot->hasStarted()) {
                throw ValidationException::withMessages([
                    'reservation' => '診察の開始時刻より前は「診察済み」にできません。',
                ]);
            }

            $locked->status = ReservationStatus::Completed;
            $locked->completed_at = now();
            $locked->save();

            AccessLog::record($doctor, AccessAction::ConsultationCompleted, $locked, $ipAddress);

            return $locked;
        });
    }
}
