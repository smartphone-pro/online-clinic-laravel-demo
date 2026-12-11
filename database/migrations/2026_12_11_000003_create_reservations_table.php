<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            // 医療データに紐づくため、親の削除で連鎖削除しない（restrict）。
            // MySQL では生成列の元になる列の外部キーに CASCADE / SET NULL を使えないという制約もある。
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('booked');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // 二重予約の防止を DB でも保証する。
            // 有効な予約（キャンセル以外）だけが枠 ID を持つ生成列に UNIQUE を張る。
            // キャンセル済みは NULL になり、UNIQUE は複数の NULL を許すので同じ枠を取り直せる。
            $table->unsignedBigInteger('active_time_slot_id')
                ->nullable()
                ->storedAs("CASE WHEN status = 'cancelled' THEN NULL ELSE time_slot_id END")
                ->unique();

            // 患者の「自分の予約一覧」用
            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
