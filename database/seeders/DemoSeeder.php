<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\SymptomOnset;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * デモ用データ。人物はすべて架空で、明らかにダミーとわかる名前にしている。
 * ログイン用パスワードは全員 "password"（デモ専用）。
 */
class DemoSeeder extends Seeder
{
    /** 1日の枠の開始時刻 */
    private const SLOT_TIMES = ['10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30'];

    public function run(): void
    {
        $doctorA = User::factory()->doctor()->create(['name' => 'デモ医師 A（内科）', 'email' => 'doctor1@example.com']);
        $doctorB = User::factory()->doctor()->create(['name' => 'デモ医師 B（皮膚科）', 'email' => 'doctor2@example.com']);
        $patient1 = User::factory()->patient()->create(['name' => 'デモ患者 1', 'email' => 'patient1@example.com']);
        $patient2 = User::factory()->patient()->create(['name' => 'デモ患者 2', 'email' => 'patient2@example.com']);

        // 昨日から7日後までの枠（昨日の分は診察済みの履歴用）
        $today = CarbonImmutable::today();
        foreach ([$doctorA, $doctorB] as $doctor) {
            for ($day = -1; $day <= 7; $day++) {
                foreach (self::SLOT_TIMES as $time) {
                    [$hour, $minute] = array_map('intval', explode(':', $time));
                    $startsAt = $today->addDays($day)->setTime($hour, $minute);
                    TimeSlot::create([
                        'doctor_id' => $doctor->id,
                        'starts_at' => $startsAt,
                        'ends_at' => $startsAt->addMinutes(30),
                    ]);
                }
            }
        }

        $slot = fn (User $doctor, int $day, string $time): TimeSlot => TimeSlot::query()
            ->where('doctor_id', $doctor->id)
            ->where('starts_at', $today->addDays($day)->setTimeFromTimeString($time))
            ->firstOrFail();

        // 患者1: 昨日の診察済み（問診あり）
        $doneSlot = $slot($doctorA, -1, '10:00');
        $done = $this->reserve($patient1, $doneSlot, ReservationStatus::Completed);
        $this->questionnaire($done, $doneSlot, '（デモ）3日前から喉の痛みと微熱があります。', SymptomOnset::WithinWeek);

        // 患者1: 明日の予約（問診提出済み）と、明後日の予約（問診未提出）
        $upcomingSlot = $slot($doctorA, 1, '10:00');
        $upcoming = $this->reserve($patient1, $upcomingSlot);
        $this->questionnaire($upcoming, $upcomingSlot, '（デモ）咳が続いていて、夜に眠りにくいです。', SymptomOnset::WithinMonth, allergies: '（デモ）花粉');
        $this->reserve($patient1, $slot($doctorB, 2, '14:00'));

        // 患者2: 明日の予約（問診提出済み）と、キャンセル済み（同じ枠は再び予約できる）
        $otherSlot = $slot($doctorA, 1, '10:30');
        $other = $this->reserve($patient2, $otherSlot);
        $this->questionnaire($other, $otherSlot, '（デモ）腹痛と吐き気があります。', SymptomOnset::Today);
        $this->reserve($patient2, $slot($doctorA, 1, '11:00'), ReservationStatus::Cancelled);

        // 医師側のデモ用: 開始時刻を過ぎた「予約済み」（診察済みにできる状態）。起動した時刻の1時間前に枠を作る
        // （0時台に起動したときは本日0:00。医師の一覧は本日以降を表示するため、前日にはしない）
        $startsAt = now()->startOfHour()->subHour()->max(today());
        $ongoingSlot = TimeSlot::firstOrCreate(
            ['doctor_id' => $doctorA->id, 'starts_at' => $startsAt],
            ['ends_at' => $startsAt->addMinutes(30)],
        );
        $ongoing = $this->reserve($patient2, $ongoingSlot);
        $this->questionnaire($ongoing, $ongoingSlot, '（デモ）昨日から熱があり、関節が痛みます。', SymptomOnset::Today);
    }

    private function reserve(User $patient, TimeSlot $slot, ReservationStatus $status = ReservationStatus::Booked): Reservation
    {
        $reservation = new Reservation(['time_slot_id' => $slot->id, 'patient_id' => $patient->id]);
        $reservation->status = $status;
        $reservation->cancelled_at = $status === ReservationStatus::Cancelled ? $slot->starts_at->subDay() : null;
        $reservation->completed_at = $status === ReservationStatus::Completed ? $slot->ends_at : null;
        $reservation->save();

        return $reservation;
    }

    private function questionnaire(Reservation $reservation, TimeSlot $slot, string $complaint, SymptomOnset $onset, ?string $allergies = 'なし'): void
    {
        $reservation->questionnaire()->create([
            'chief_complaint' => $complaint,
            'symptom_onset' => $onset,
            'allergies' => $allergies,
            'current_medications' => 'なし',
            'is_pregnant' => null,
            // 過去の診察分は「診察の数時間前に提出」、今後の分は「いま提出」とする
            'submitted_at' => $slot->hasStarted() ? $slot->starts_at->subHours(3) : now(),
        ]);
    }
}
