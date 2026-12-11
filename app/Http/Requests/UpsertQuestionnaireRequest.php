<?php

namespace App\Http\Requests;

use App\Enums\SymptomOnset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 問診の入力チェック。項目は固定（フォームビルダーは対象外）。
 */
class UpsertQuestionnaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 予約の持ち主かどうかはルートの can:updateQuestionnaire で確認済み
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'chief_complaint' => ['required', 'string', 'max:1000'],
            'symptom_onset' => ['required', Rule::in(array_column(SymptomOnset::cases(), 'value'))],
            'allergies' => ['nullable', 'string', 'max:500'],
            'current_medications' => ['nullable', 'string', 'max:500'],
            'is_pregnant' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'chief_complaint' => '今日はどうされましたか',
            'symptom_onset' => '症状はいつからですか',
            'allergies' => 'アレルギー',
            'current_medications' => '服用中の薬',
            'is_pregnant' => '妊娠の可能性',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => '「:attribute」を入力してください。',
            'symptom_onset.required' => '「:attribute」を選んでください。',
            'max' => '「:attribute」は:max文字以内で入力してください。',
            'string' => '「:attribute」の形式が正しくありません。',
            'in' => '「:attribute」の選択肢が正しくありません。',
            'boolean' => '「:attribute」の選択肢が正しくありません。',
        ];
    }
}
