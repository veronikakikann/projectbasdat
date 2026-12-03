<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Rating;

class LandingController extends Controller
{
    /**
     * Beranda publik. Menghitung ringkasan penilaian dari tabel rating
     * agar bagian "Penilaian pengguna" selalu mengikuti data sebenarnya.
     */
    public function home()
    {
        $total = Rating::count();

        $penilaian = null;

        if ($total > 0) {
            // arah_rating: pemberi_ke_pekerja = nilai untuk pencari kerja,
            //              pekerja_ke_pemberi = nilai untuk pemberi kerja.
            $ringkas = function (string $arah): array {
                $skor = Rating::where('arah_rating', $arah)
                    ->selectRaw('skor, COUNT(*) as jumlah')
                    ->groupBy('skor')
                    ->pluck('jumlah', 'skor');

                $jumlah = (int) $skor->sum();
                $rata = $jumlah > 0
                    ? $skor->map(fn ($n, $s) => $n * $s)->sum() / $jumlah
                    : 0;

                $sebaran = [];
                foreach ([5, 4, 3, 2, 1] as $bintang) {
                    $sebaran[$bintang] = $jumlah > 0
                        ? round(($skor[$bintang] ?? 0) / $jumlah * 100)
                        : 0;
                }

                return ['jumlah' => $jumlah, 'rata' => $rata, 'sebaran' => $sebaran];
            };

            $empatKeAtas = Rating::where('skor', '>=', 4)->count();

            // Hanya kategori positif yang ditampilkan di halaman publik.
            $kategori = Rating::whereIn('kategori_komentar', ['hasil rapi', 'tepat waktu', 'ramah'])
                ->selectRaw('kategori_komentar, COUNT(*) as jumlah')
                ->groupBy('kategori_komentar')
                ->orderByDesc('jumlah')
                ->pluck('kategori_komentar')
                ->map(fn ($k) => ucfirst($k))
                ->all();

            $penilaian = [
                'total'    => $total,
                'pencari'  => $ringkas('pemberi_ke_pekerja'),
                'pemberi'  => $ringkas('pekerja_ke_pemberi'),
                'selesai'  => Lamaran::where('status_lamaran', 'selesai')->count(),
                'persen4'  => round($empatKeAtas / $total * 100),
                'kategori' => $kategori,
            ];
        }

        return view('landing.home', compact('penilaian'));
    }
}
