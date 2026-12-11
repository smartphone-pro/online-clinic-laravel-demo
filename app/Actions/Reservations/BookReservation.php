<?php

namespace App\Actions\Reservations;

use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * 患者が枠を予約する。
 *
 * 同時に同じ枠が予約されても1件だけが成功するよう、
 * 1) トランザクション内で枠の行をロックしてから空きを確認し、
 * 2) それでも競合した場合は DB の UNIQUE 制約（reservations.active_time_slot_id）の違反を捕まえて、
 *    利用者向けのメッセージに変換する。
 */
class BookReservation
{
    public function handle(User $patient, int $timeSlotId): Reservation
    {
        try {
            $reservation = DB::transaction(function () use ($patient, $timeSlotId): Reservation {
                // 同じ患者の予約処理も直列化する（別の医師の同時刻枠を同時に取る、を防ぐ）
                User::query()->whereKey($patient->id)->lockForUpdate()->first();

                $slot = TimeSlot::query()->lockForUpdate()->findOrFail($timeSlotId);

                if ($slot->hasStarted()) {
                    throw $this->error('開始時刻を過ぎた枠は予約できません。');
                }

                if ($slot->activeReservation()->exists()) {
                    throw $this->error('この枠はすでに予約されています。別の枠をお選びください。');
                }

                $overlaps = $patient->reservations()
                    ->active()
                    ->whereHas('timeSlot', fn ($query) => $query
                        ->where('starts_at', '<', $slot->ends_at)
                        ->where('ends_at', '>', $slot->starts_at))
                    ->exists();

                if ($overlaps) {
                    throw $this->error('同じ時間帯に別の予約があります。');
                }

                $reservation = new Reservation([
                    'time_slot_id' => $slot->id,
                    'patient_id' => $patient->id,
                ]);
                $reservation->save();

                return $reservation;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->error('この枠はすでに予約されています。別の枠をお選びください。');
        }

        // ログには ID だけを残す（氏名・症状などは書かない）
        Log::info('reservation.booked', [
            'reservation_id' => $reservation->id,
            'patient_id' => $patient->id,
            'time_slot_id' => $reservation->time_slot_id,
        ]);

        return $reservation;
    }

    private function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['time_slot_id' => $message]);
    }
}
