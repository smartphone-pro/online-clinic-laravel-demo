<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 医師ごとの診療枠。1枠 = 1名の予約。
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();

            // 同じ医師に同じ開始時刻の枠を二重に作らない。医師別の日時順一覧もこの索引で引ける。
            $table->unique(['doctor_id', 'starts_at']);
            // 患者向けの「今後の空き枠」一覧（全医師・日時順）用
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
    }
};
