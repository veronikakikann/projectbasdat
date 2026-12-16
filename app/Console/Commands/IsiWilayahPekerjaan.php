<?php

namespace App\Console\Commands;

use App\Support\WilayahPemeta;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IsiWilayahPekerjaan extends Command
{
    protected $signature = 'wilayah:isi-pekerjaan';

    protected $description = 'Isi id_kecamatan/id_kelurahan lowongan lama dari teks kolom lokasi (hanya baris yang masih kosong)';

    public function handle(): int
    {
        if (! Schema::hasTable('kelurahan') || ! Schema::hasColumn('pekerjaan', 'id_kelurahan')) {
            $this->error('Tabel wilayah belum ada. Jalankan: php artisan migrate');

            return self::FAILURE;
        }

        if (! DB::table('kelurahan')->exists()) {
            (new \Database\Seeders\WilayahSurabayaSeeder)->run();
        }

        $pemeta = new WilayahPemeta(
            DB::table('kelurahan as kl')
                ->join('kecamatan as kc', 'kc.id_kecamatan', '=', 'kl.id_kecamatan')
                ->get(['kl.id_kelurahan', 'kl.id_kecamatan', 'kl.nama as kelurahan', 'kc.nama as kecamatan'])
        );

        $terisi = 0;
        $kosong = [];
        DB::table('pekerjaan')
            ->where(fn ($q) => $q->whereNull('id_kecamatan')->orWhereNull('id_kelurahan'))
            ->orderBy('id_pekerjaan')
            ->get(['id_pekerjaan', 'lokasi'])
            ->each(function ($p) use ($pemeta, &$terisi, &$kosong) {
                $hasil = $pemeta->cocokkan($p->lokasi);
                if ($hasil === null) {
                    $kosong[$p->lokasi ?? '(kosong)'] = true;

                    return;
                }
                DB::table('pekerjaan')->where('id_pekerjaan', $p->id_pekerjaan)->update($hasil);
                $terisi++;
            });

        $this->info("Terisi: $terisi lowongan. Tidak cocok: ".count($kosong).' alamat berbeda (tetap "Belum dipetakan").');
        foreach (array_slice(array_keys($kosong), 0, 15) as $alamat) {
            $this->line("  - $alamat");
        }

        return self::SUCCESS;
    }
}
