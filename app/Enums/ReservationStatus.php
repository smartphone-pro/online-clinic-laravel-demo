<?php

namespace App\Enums;

/**
 * 予約の状態。遷移は booked → cancelled（患者が開始前に取消）／ booked → completed（担当医が診察済みにする）のみ。
 */
enum ReservationStatus: string
{
    case Booked = 'booked';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Booked => '予約済み',
            self::Cancelled => 'キャンセル',
            self::Completed => '診察済み',
        };
    }

    /**
     * 枠を占有している状態か（キャンセル以外は占有する）。
     */
    public function occupiesSlot(): bool
    {
        return $this !== self::Cancelled;
    }
}
