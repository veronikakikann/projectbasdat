<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah lamaran.tanggal_selesai: tanggal status lamaran berubah menjadi 'selesai'.
 * Dipakai Data Warehouse 2 (Upah) sebagai dimensi waktu.
 * Aman dijalankan berulang. Data lama diisi dari tanggal_upload bukti terakhir
 * (bila kosong, dari tanggal_submit lamaran).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lamaran')) {
            return;
        }

        if (! Schema::hasColumn('lamaran', 'tanggal_selesai')) {
            Schema::table('lamaran', function (Blueprint $table) {
                $table->date('tanggal_selesai')->nullable()->after('tanggal_submit');
            });
        }

        DB::statement("
            UPDATE lamaran l
            SET l.tanggal_selesai = COALESCE(
                (SELECT MAX(b.tanggal_upload) FROM bukti_penyelesaian b WHERE b.id_lamaran = l.id_lamaran),
                l.tanggal_submit)
            WHERE l.status_lamaran = 'selesai' AND l.tanggal_selesai IS NULL
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('lamaran', 'tanggal_selesai')) {
            Schema::table('lamaran', fn (Blueprint $table) => $table->dropColumn('tanggal_selesai'));
        }
    }
};
