<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pemberi_kerja', 'pencari_kerja', 'keahlian_pencari_kerja'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->text('alasan_penolakan')->nullable();
            });
        }

        Schema::table('notifikasi', function (Blueprint $table): void {
            $table->string('tautan', 512)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['pemberi_kerja', 'pencari_kerja', 'keahlian_pencari_kerja'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('alasan_penolakan');
            });
        }

        Schema::table('notifikasi', function (Blueprint $table): void {
            $table->dropColumn('tautan');
        });
    }
};
