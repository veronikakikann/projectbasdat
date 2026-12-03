<?php

use Database\Seeders\WilayahSurabayaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tabelBerlokasi = ['pencari_kerja', 'pemberi_kerja', 'pekerjaan'];

    public function up(): void
    {
        Schema::create('kecamatan', function (Blueprint $t) {
            $t->id('id_kecamatan');
            $t->string('nama', 50)->unique();
        });

        Schema::create('kelurahan', function (Blueprint $t) {
            $t->id('id_kelurahan');
            $t->foreignId('id_kecamatan')->constrained('kecamatan', 'id_kecamatan');
            $t->string('nama', 60);
            $t->unique(['id_kecamatan', 'nama']);
        });

        // Nullable supaya data lama tetap valid sampai di-backfill.
        foreach ($this->tabelBerlokasi as $tabel) {
            Schema::table($tabel, function (Blueprint $t) {
                $t->foreignId('id_kecamatan')->nullable()->constrained('kecamatan', 'id_kecamatan');
                $t->foreignId('id_kelurahan')->nullable()->constrained('kelurahan', 'id_kelurahan');
            });
        }

        (new WilayahSurabayaSeeder)->run();
    }

    public function down(): void
    {
        foreach ($this->tabelBerlokasi as $tabel) {
            Schema::table($tabel, function (Blueprint $t) {
                $t->dropConstrainedForeignId('id_kelurahan');
                $t->dropConstrainedForeignId('id_kecamatan');
            });
        }
        Schema::dropIfExists('kelurahan');
        Schema::dropIfExists('kecamatan');
    }
};
