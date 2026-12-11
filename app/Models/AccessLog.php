<?php

namespace App\Models;

use App\Enums\AccessAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * 医師による閲覧・操作の記録。追記のみで、更新・削除はアプリから行えない。
 * 内容（症状など）は記録せず、誰が・いつ・何に・何をしたかの ID だけを残す。
 *
 * @property int $id
 * @property int $actor_id
 * @property AccessAction $action
 * @property string $subject_type
 * @property int $subject_id
 * @property string|null $ip_address
 * @property CarbonImmutable $created_at
 * @property-read User $actor
 */
#[Fillable(['actor_id', 'action', 'subject_type', 'subject_id', 'ip_address'])]
class AccessLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'action' => AccessAction::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('access_logs は追記のみです。'));
        static::deleting(fn () => throw new LogicException('access_logs は追記のみです。'));
    }

    public static function record(User $actor, AccessAction $action, Model $subject, ?string $ipAddress): self
    {
        return self::create([
            'actor_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'ip_address' => $ipAddress,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
