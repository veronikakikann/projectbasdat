<?php

namespace App\Http\Controllers\Pencari;

use App\Http\Controllers\Controller;
use App\Models\Pekerjaan;
use App\Models\PencariKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PekerjaanController extends Controller
{
    public function index(Request $request)
    {
        $idPencari = session('user_id');

        $pencari = PencariKerja::find($idPencari);

        if (! $pencari) {
            return redirect()
                ->route('login')
                ->with(
                    'error',
                    'Data Pencari Kerja tidak ditemukan.'
                );
        }

        $keahlianTerverifikasi = $pencari->keahlianTerverifikasi()
            ->orderBy('nama_keahlian')->get()->unique('id_keahlian')->values();
        $keahlianIds = $keahlianTerverifikasi->pluck('id_keahlian')->map(fn ($id) => (int) $id);
        $filterKeahlian = $request->query('id_keahlian', '');
        if ($filterKeahlian !== 'saya'
            && (! is_string($filterKeahlian) || ! ctype_digit($filterKeahlian) || ! $keahlianIds->containsStrict((int) $filterKeahlian))) {
            $filterKeahlian = '';
        }

        $query = Pekerjaan::with(['pemberiKerja', 'keahlian'])->where('status_pekerjaan', 'tersedia');
        if ($filterKeahlian === 'saya') {
            $query->whereIn('id_keahlian', $keahlianIds);
        } elseif ($filterKeahlian !== '') {
            $query->where('id_keahlian', (int) $filterKeahlian);
        }

        $daftarKecamatan = DB::table('kecamatan')->orderBy('nama')->get(['id_kecamatan', 'nama']);
        $filterKecamatan = $request->query('id_kecamatan', '');
        if (is_string($filterKecamatan) && ctype_digit($filterKecamatan) && (int) $filterKecamatan > 0) {
            $query->where('id_kecamatan', (int) $filterKecamatan);
        } else {
            $filterKecamatan = '';
        }

        $lokasi = $request->query('lokasi', '');
        $lokasi = is_string($lokasi) ? trim($lokasi) : '';
        if ($lokasi !== '') {
            $query->where('lokasi', 'like', '%'.$lokasi.'%');
        }

        $punyaKoordinat = $pencari->latitude !== null && $pencari->longitude !== null;
        $dekat = $punyaKoordinat && $request->boolean('dekat');
        if ($dekat) {
            $latitude = (float) $pencari->latitude;
            $latitudeMargin = rad2deg(10 / 6371);
            $query->whereNotNull('latitude')->whereNotNull('longitude')
                ->whereBetween('latitude', [$latitude - $latitudeMargin, $latitude + $latitudeMargin]);
        }

        $pekerjaan = $query->orderByDesc('tanggal_posting')->orderByDesc('id_pekerjaan')->get();
        if ($punyaKoordinat) {
            foreach ($pekerjaan as $job) {
                if ($job->latitude !== null && $job->longitude !== null) {
                    $job->jarak_km = $this->jarak($pencari, $job);
                }
            }
        }

        if ($dekat) {
            $pekerjaan = $pekerjaan->filter(fn (Pekerjaan $job): bool => $job->jarak_km <= 10)
                ->sortBy('jarak_km')->values();
        }

        return view(
            'pencari.pekerjaan.index',
            compact(
                'pekerjaan',
                'keahlianTerverifikasi',
                'keahlianIds',
                'filterKeahlian',
                'daftarKecamatan',
                'filterKecamatan',
                'lokasi',
                'punyaKoordinat',
                'dekat'
            )
        );
    }

    private function jarak(PencariKerja $pencari, Pekerjaan $pekerjaan): float
    {
        $asal = deg2rad((float) $pencari->latitude);
        $tujuan = deg2rad((float) $pekerjaan->latitude);
        $deltaLon = deg2rad((float) $pekerjaan->longitude - (float) $pencari->longitude);
        $a = sin(($tujuan - $asal) / 2) ** 2 + cos($asal) * cos($tujuan) * sin($deltaLon / 2) ** 2;

        return 6371 * 2 * asin(sqrt(max(0, min(1, $a))));
    }

    public function show(Pekerjaan $pekerjaan)
    {
        /*
         * Ambil lamaran milik Pencari yang sedang login
         * untuk lowongan ini.
         */
        $lamaranSaya = $pekerjaan
            ->lamaran()
            ->with('buktiPenyelesaian')
            ->where(
                'id_pencari',
                session('user_id')
            )
            ->first();

        $sudahMelamar = $lamaranSaya !== null;
        $keahlianSesuai = ! $sudahMelamar && PencariKerja::findOrFail(session('user_id'))
            ->keahlianTerverifikasi()->where('keahlian.id_keahlian', $pekerjaan->id_keahlian)->exists();

        /*
         * Pencari boleh membuka:
         * 1. lowongan yang masih tersedia, atau
         * 2. lowongan yang memang sudah pernah dia lamar.
         *
         * Ini membuat detail tetap bisa dibuka setelah
         * lowongan berubah menjadi penuh/sedang dikerjakan.
         */
        abort_unless(
            $pekerjaan->status_pekerjaan === 'tersedia'
            || $sudahMelamar,
            404
        );

        $pekerjaan->load([
            'pemberiKerja',
            'keahlian',
        ]);

        $jumlahDiterima = $pekerjaan
            ->jumlahDiterima();

        return view(
            'pencari.pekerjaan.show',
            compact(
                'pekerjaan',
                'sudahMelamar',
                'keahlianSesuai',
                'lamaranSaya',
                'jumlahDiterima'
            )
        );
    }
}
