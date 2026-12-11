<?php

namespace Tests\Feature\Security;

use App\Models\Questionnaire;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 画面・操作ごとの「誰が使えるか」を一覧で確認する。
 *  - 未ログイン → ログイン画面へ
 *  - 役割違い（患者が医師用、医師が患者用）→ 403
 *  - 役割は合っているが他人のデータ（他の患者の予約、担当外の予約）→ 404
 */
class AuthorizationMatrixTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: bool, 3: string}>
     *                                                                        [メソッド, ルート名, 予約 ID を取るか, 使える役割]
     */
    public static function routes(): array
    {
        return [
            '空き枠一覧' => ['get', 'slots.index', false, 'patient'],
            '予約一覧' => ['get', 'reservations.index', false, 'patient'],
            '予約する' => ['post', 'reservations.store', false, 'patient'],
            '予約の取り消し' => ['patch', 'reservations.cancel', true, 'patient'],
            '問診の表示' => ['get', 'reservations.questionnaire.edit', true, 'patient'],
            '問診の送信' => ['put', 'reservations.questionnaire.update', true, 'patient'],
            '担当の予約' => ['get', 'doctor.reservations.index', false, 'doctor'],
            '予約の詳細（医師）' => ['get', 'doctor.reservations.show', true, 'doctor'],
            '診察済みにする' => ['patch', 'doctor.reservations.complete', true, 'doctor'],
        ];
    }

    /**
     * 個々の予約を対象にする画面・操作だけ。
     *
     * @return array<string, array{0: string, 1: string, 2: bool, 3: string}>
     */
    public static function reservationRoutes(): array
    {
        return array_filter(self::routes(), fn (array $route) => $route[2]);
    }

    private function url(string $route, bool $withReservation, Reservation $reservation): string
    {
        return $withReservation ? route($route, $reservation) : route($route);
    }

    #[DataProvider('routes')]
    public function test_guests_are_sent_to_login(string $method, string $route, bool $withReservation, string $role): void
    {
        $reservation = Reservation::factory()->create();

        $this->{$method}($this->url($route, $withReservation, $reservation))
            ->assertRedirect(route('login')); // 役割（$role）にかかわらず同じ
    }

    #[DataProvider('routes')]
    public function test_the_wrong_role_is_forbidden(string $method, string $route, bool $withReservation, string $role): void
    {
        $reservation = Reservation::factory()->create();
        $wrongRole = $role === 'patient' ? User::factory()->doctor()->create() : User::factory()->patient()->create();

        $this->actingAs($wrongRole)
            ->{$method}($this->url($route, $withReservation, $reservation))
            ->assertForbidden();
    }

    #[DataProvider('reservationRoutes')]
    public function test_someone_elses_reservation_is_not_found(string $method, string $route, bool $withReservation, string $role): void
    {
        $reservation = Reservation::factory()->create();
        Questionnaire::factory()->for($reservation)->create();
        $sameRoleStranger = $role === 'patient' ? User::factory()->patient()->create() : User::factory()->doctor()->create();

        $this->actingAs($sameRoleStranger)
            ->{$method}($this->url($route, $withReservation, $reservation))
            ->assertNotFound();
    }
}
