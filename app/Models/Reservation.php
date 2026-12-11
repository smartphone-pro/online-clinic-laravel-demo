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
     * 指定した医師が担当する予約。
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function assignedTo(Builder $query, User $doctor): void
    {
        $query->whereHas('timeSlot', fn (Builder $slot) => $slot->where('doctor_id', $doctor->id));
    }

    public function isBooked(): bool
    {
        return $this->status === ReservationStatus::Booked;
    }
}
