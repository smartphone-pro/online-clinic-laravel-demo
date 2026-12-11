<?php

namespace Tests\Feature\Security;

use App\Enums\SymptomOnset;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * 予約〜問診〜医師の閲覧・診察済みまでの一連の操作で、
 * アプリのログに問診の内容や患者の氏名が書かれないことを確認する。
 */
class PersonalDataInLogsTest extends TestCase
{
    use RefreshDatabase;

    private const COMPLAINT = '（テスト）ログに出てはいけない主訴';

    private const MEDICATION = '（テスト）ログに出てはいけない薬';

    public function test_logs_contain_ids_only_through_the_whole_flow(): void
    {
        /** @var list<string> $logged */
        $logged = [];
        Log::listen(function (MessageLogged $event) use (&$logged): void {
            $logged[] = $event->level.' '.$event->message.' '.json_encode($event->context, JSON_UNESCAPED_UNICODE);
        });

        $doctor = User::factory()->doctor()->create();
        $patient = User::factory()->patient()->create(['name' => '（テスト）患者 氏名']);

        // 予約（開始済みの枠は予約できないため、未来の枠で予約してから時刻を進める）
        $futureSlot = TimeSlot::factory()->for($doctor, 'doctor')->startingAt(now()->addHour()->startOfHour())->create();
        $this->actingAs($patient)->post(route('reservations.store'), ['time_slot_id' => $futureSlot->id])->assertSessionHasNoErrors();
        $reservation = Reservation::query()->sole();

        // 入力エラー（主訴は書いたが選択肢が未選択）
        $this->put(route('reservations.questionnaire.update', $reservation), [
            'chief_complaint' => self::COMPLAINT,
            'symptom_onset' => '',
        ])->assertSessionHasErrors('symptom_onset');

        // 正常な送信
        $this->put(route('reservations.questionnaire.update', $reservation), [
            'chief_complaint' => self::COMPLAINT,
            'symptom_onset' => SymptomOnset::Today->value,
            'current_medications' => self::MEDICATION,
        ])->assertSessionHasNoErrors();

        // 医師の閲覧と診察済み（開始時刻を過ぎた状態にする）
        $this->travelTo($futureSlot->starts_at->addMinutes(5));
        $this->actingAs($doctor)->get(route('doctor.reservations.show', $reservation))->assertOk();
        $this->patch(route('doctor.reservations.complete', $reservation))->assertSessionHasNoErrors();

        $this->assertNotEmpty($logged, 'ログが1件も出ていない（テストの前提が崩れている）');
        $all = implode("\n", $logged);
        $this->assertStringContainsString('questionnaire.submitted', $all);
        $this->assertStringNotContainsString(self::COMPLAINT, $all);
        $this->assertStringNotContainsString(self::MEDICATION, $all);
        $this->assertStringNotContainsString('（テスト）患者 氏名', $all);
    }
}
