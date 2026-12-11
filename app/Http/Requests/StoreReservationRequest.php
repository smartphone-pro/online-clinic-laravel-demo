<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 予約リクエストの形式チェック。
 * 空きの有無や時間の重なりは、ロックを取ったうえで BookReservation が判断する（ここで見ると競合に弱いため）。
 */
class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 患者であることはルートの role:patient で確認済み
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'time_slot_id.required' => '予約する枠を選んでください。',
            'time_slot_id.integer' => '予約する枠の指定が正しくありません。',
            'time_slot_id.exists' => '指定された枠が見つかりません。',
        ];
    }
}
