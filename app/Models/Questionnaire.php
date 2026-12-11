<?php

namespace App\Models;

use App\Enums\SymptomOnset;
use Carbon\CarbonImmutable;
use Database\Factories\QuestionnaireFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 問診。症状などの自由記述は要配慮個人情報にあたるため、
 * - 保存時に暗号化する（encrypted キャスト。鍵は APP_KEY）
 * - toArray()/JSON に含めない（Hidden）。画面へは必要な項目だけを明示的に渡す
 *
 * @property int $id
 * @property int $reservation_id
 * @property string $chief_complaint
 * @property SymptomOnset $symptom_onset
 * @property string|null $allergies
 * @property string|null $current_medications
 * @property bool|null $is_pregnant
 * @property CarbonImmutable $submitted_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Reservation $reservation
 */
#[Fillable(['chief_complaint', 'symptom_onset', 'allergies', 'current_medications', 'is_pregnant', 'submitted_at'])]
#[Hidden(['chief_complaint', 'allergies', 'current_medications', 'is_pregnant'])]
class Questionnaire extends Model
{
    /** @use HasFactory<QuestionnaireFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'chief_complaint' => 'encrypted',
            'allergies' => 'encrypted',
            'current_medications' => 'encrypted',
            'symptom_onset' => SymptomOnset::class,
            'is_pregnant' => 'boolean',
            'submitted_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
