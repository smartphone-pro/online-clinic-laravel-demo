<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * 予約に対する操作の可否（誰のデータか）を判断する。
 * 他人の予約は「存在しない」扱い（404）にして、ID を推測されても存在がわからないようにする。
 * 状態による可否（開始済みは取り消せない等）は Action 側で判断し、利用者向けのメッセージを返す。
 */
class ReservationPolicy
{
    public function cancel(User $user, Reservation $reservation): Response
    {
        return $this->ownedByPatient($user, $reservation);
    }

    /**
     * 問診の表示・入力（本人のみ。状態による可否は SubmitQuestionnaire が判断）。
     */
    public function updateQuestionnaire(User $user, Reservation $reservation): Response
    {
        return $this->ownedByPatient($user, $reservation);
    }

    /**
     * 医師として予約の詳細（問診を含む）を見る。担当医のみ。
     */
    public function viewAsDoctor(User $user, Reservation $reservation): Response
    {
        return $this->assignedToDoctor($user, $reservation);
    }

    /**
     * 診察済みにする。担当医のみ（状態による可否は CompleteConsultation が判断）。
     */
    public function complete(User $user, Reservation $reservation): Response
    {
        return $this->assignedToDoctor($user, $reservation);
    }

    private function assignedToDoctor(User $user, Reservation $reservation): Response
    {
        return $user->isDoctor() && $reservation->timeSlot()->where('doctor_id', $user->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function ownedByPatient(User $user, Reservation $reservation): Response
    {
        return $user->isPatient() && $reservation->patient_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
