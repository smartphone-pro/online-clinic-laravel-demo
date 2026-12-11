<?php

namespace Database\Factories;

use App\Enums\SymptomOnset;
use App\Models\Questionnaire;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Questionnaire>
 */
class QuestionnaireFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'chief_complaint' => '（テスト）喉の痛みと微熱があります。',
            'symptom_onset' => SymptomOnset::WithinWeek,
            'allergies' => 'なし',
            'current_medications' => 'なし',
            'is_pregnant' => null,
            'submitted_at' => now(),
        ];
    }
}
