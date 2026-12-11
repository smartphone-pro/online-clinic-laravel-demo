<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 問診。1予約につき1件。自由記述の3項目はアプリ側で暗号化して保存するため TEXT 型（暗号文は平文より長い）。
        // 暗号化した列は検索・並べ替えに使えない。検索が必要になったら別途ハッシュ列などを設計する。
        Schema::create('questionnaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->text('chief_complaint');
            $table->string('symptom_onset', 20);
            $table->text('allergies')->nullable();
            $table->text('current_medications')->nullable();
            $table->boolean('is_pregnant')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questionnaires');
    }
};
