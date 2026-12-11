<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // MySQL の ENUM 型は値の追加でテーブル再構築が必要になるため、文字列＋アプリ側の Enum で管理する。
            // 新規登録は既定で患者。役割は一括代入の対象にしない（User の Fillable に含めない）。
            $table->string('role', 20)->default('patient')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
