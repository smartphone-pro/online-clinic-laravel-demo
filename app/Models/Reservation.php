<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * 予約。状態（status）は一括代入させず、Action の中でだけ変更する。
 *
 * @property int $id
 * @property int $time_slot_id
 * @property int $patient_id
 * @property ReservationStatus $status
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $completed_at
 * @property int|null $active_time_slot_id DB の生成列（読み取り専用）
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read TimeSlot $timeSlot
 * @property-read User $patient
 * @property-read Questionnaire|null $questionnaire
 */
#[Fillable(['time_slot_id', 'patient_id'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'booked',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'cancelled_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<TimeSlot, $this> */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /** @return BelongsTo<User, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    /** @return HasOne<Questionnaire, $this> */
    public function questionnaire(): HasOne
    {
        return $this->hasOne(Questionnaire::class);
    }

    /**
     * 枠を占有している予約（キャンセル以外）。
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', '!=', ReservationStatus::Cancelled->value);
    }

    /**
     * 指定した医師が担当する、指定日時以降の予約（開始日時の昇順）。
     *
     * time_slots の (doctor_id, starts_at) 索引を範囲で使えるよう、EXISTS ではなく JOIN で絞り込む。
     * 実行計画の比較は docs/explain.md を参照。
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forDoctorFrom(Builder $query, User $doctor, CarbonImmutable $from): void
    {
        $query->select('reservations.*')
            ->join('time_slots', 'time_slots.id', '=', 'reservations.time_slot_id')
            ->where('time_slots.doctor_id', $doctor->id)
            ->where('time_slots.starts_at', '>=', $from)
            ->orderBy('time_slots.starts_at');
    }

    public function isBooked(): bool
    {
        return $this->status === ReservationStatus::Booked;
    }
}
