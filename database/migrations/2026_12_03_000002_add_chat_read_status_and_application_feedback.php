<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan_lamaran', function (Blueprint $table): void {
            $table->timestamp('dibaca_pada')->nullable();
            $table->index(['id_lamaran', 'dibaca_pada', 'peran_pengirim'], 'pesan_lamaran_belum_baca_index');
        });

        Schema::table('notifikasi', function (Blueprint $table): void {
            $table->string('kunci_aktivitas', 100)->nullable()->unique();
            $table->index(['tipe_user', 'id_user', 'status_baca'], 'notifikasi_penerima_baca_index');
        });

        Schema::table('lamaran', function (Blueprint $table): void {
            $table->string('alasan_penolakan', 1000)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lamaran', function (Blueprint $table): void {
            $table->dropColumn('alasan_penolakan');
        });

        Schema::table('notifikasi', function (Blueprint $table): void {
            $table->dropIndex('notifikasi_penerima_baca_index');
            $table->dropUnique(['kunci_aktivitas']);
            $table->dropColumn('kunci_aktivitas');
        });

        Schema::table('pesan_lamaran', function (Blueprint $table): void {
            $table->dropIndex('pesan_lamaran_belum_baca_index');
            $table->dropColumn('dibaca_pada');
        });
    }
};
