<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Dashboard data warehouse untuk admin.
 *
 * Membaca database dw_bursa_kerja (koneksi "dw") dan menampilkan tiga DW:
 *  - lowongan : fact_lowongan (DW1)
 *  - upah     : fact_upah     (DW2)
 *  - rating   : fact_rating   (DW3)
 *
 * Operasi OLAP lewat parameter URL:
 *  - Drill-down / roll-up : tahun -> bulan -> tanggal (parameter tahun dan bulan)
 *  - Slice                : satu nilai dimensi, misalnya keahlian atau lokasi
 *  - Dice                 : gabungan beberapa filter sekaligus
 */
class DashboardDwController extends Controller
{
    /** Konfigurasi tiap DW: tabel fakta, ukuran (measure), dan dimensi tambahan untuk slice. */
    private const DW = [
        'lowongan' => [
            'judul' => 'DW1 Lowongan',
            'fact' => 'fact_lowongan',
            'utama' => 'jumlah_lowongan',
            'ukuran' => [
                'jumlah_lowongan' => ['Jumlah lowongan', 'SUM(f.jumlah_lowongan)', 'int'],
                'jumlah_pekerja' => ['Pekerja dibutuhkan', 'SUM(f.jumlah_pekerja)', 'int'],
                'jumlah_pelamar' => ['Jumlah pelamar', 'SUM(f.jumlah_pelamar)', 'int'],
                'pelamar_per_lowongan' => ['Pelamar per lowongan', 'ROUND(SUM(f.jumlah_pelamar)/SUM(f.jumlah_lowongan), 2)', 'dec'],
                'keterisian' => ['Keterisian (%)', 'ROUND(100*SUM(f.jumlah_terisi)/NULLIF(SUM(f.jumlah_pekerja),0), 1)', 'dec'],
            ],
            'extra' => ['label' => 'Lokasi', 'tabel' => 'dim_lokasi', 'kunci' => 'lokasi_key', 'nama' => 'nama_lokasi'],
        ],
        'upah' => [
            'judul' => 'DW2 Upah',
            'fact' => 'fact_upah',
            'utama' => 'total_upah',
            'ukuran' => [
                'jumlah_selesai' => ['Pekerja selesai', 'SUM(f.jumlah_lamaran_selesai)', 'int'],
                'total_upah' => ['Total upah', 'SUM(f.upah)', 'rp'],
                'rata_upah' => ['Rata-rata upah per orang', 'ROUND(AVG(f.upah), 0)', 'rp'],
                'rata_lama' => ['Rata-rata lama proses (hari)', 'ROUND(AVG(f.lama_hari), 1)', 'dec'],
            ],
            'extra' => null,
        ],
        'rating' => [
            'judul' => 'DW3 Rating',
            'fact' => 'fact_rating',
            'utama' => 'rata_skor',
            'ukuran' => [
                'jumlah_rating' => ['Jumlah rating', 'SUM(f.jumlah_rating)', 'int'],
                'rata_skor' => ['Rata-rata skor', 'ROUND(AVG(f.skor), 2)', 'dec'],
            ],
            'extra' => ['label' => 'Arah rating', 'tabel' => 'dim_arah_rating', 'kunci' => 'arah_key', 'nama' => 'deskripsi'],
        ],
    ];

    private const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request): View
    {
        $tab = (string) $request->query('dw', 'lowongan');
        if (! array_key_exists($tab, self::DW)) {
            $tab = 'lowongan';
        }
        $cfg = self::DW[$tab];
        try {
            $cfg['wilayah'] = $tab === 'lowongan' ? $this->wilayahLowongan() : null;
        } catch (QueryException) {
            $cfg['wilayah'] = null;
        }
        if ($cfg['wilayah'] !== null) {
            $cfg['extra'] = null;
        }

        $filter = [
            'tahun' => $this->angka($request->query('tahun')),
            'bulan' => $this->angka($request->query('bulan')),
            'keahlian' => $this->angka($request->query('keahlian')),
            'extra' => $cfg['extra'] ? $this->angka($request->query('extra')) : null,
            'kec' => ($cfg['wilayah'] ?? false) ? $this->teks($request->query('kec')) : null,
            'kel' => ($cfg['wilayah'] ?? false) ? $this->teks($request->query('kel')) : null,
        ];
        if ($filter['kec'] === null) {
            $filter['kel'] = null;
        }
        if ($filter['tahun'] === null || ($filter['bulan'] !== null && ($filter['bulan'] < 1 || $filter['bulan'] > 12))) {
            $filter['bulan'] = null;
        }

        $dasar = ['tab' => $tab, 'tahun' => $filter['tahun'], 'bulan' => $filter['bulan'],
            'keahlian' => $filter['keahlian'], 'extra' => $filter['extra'],
            'kec' => $filter['kec'], 'kel' => $filter['kel']];
        $link = fn (array $ubah = []) => route('admin.dashboard-dw', array_filter(
            array_merge(['dw' => $tab], $this->tanpaTab($dasar), $ubah),
            fn ($v) => $v !== null && $v !== ''
        ));

        $level = $filter['tahun'] === null ? 'tahun' : ($filter['bulan'] === null ? 'bulan' : 'hari');

        try {
            $data = $this->ambilData($cfg, $filter, $level);
        } catch (Throwable $e) {
            report($e);

            return view('admin.dashboard-dw', [
                'dwError' => true,
                'daftarDw' => self::DW,
                'tab' => $tab,
                'link' => $link,
            ]);
        }

        // Tautan drill-down untuk tiap batang pada grafik waktu.
        $drill = [];
        foreach ($data['seri'] as $s) {
            $drill[] = match ($level) {
                'tahun' => $link(['tahun' => $s->nilai, 'bulan' => null]),
                'bulan' => $link(['bulan' => $s->nilai]),
                default => null,
            };
        }

        // Roll-up: jalur dari tingkat teratas ke tingkat sekarang.
        $jalur = [['Semua tahun', $filter['tahun'] === null ? null : $link(['tahun' => null, 'bulan' => null])]];
        if ($filter['tahun'] !== null) {
            $jalur[] = [(string) $filter['tahun'], $filter['bulan'] === null ? null : $link(['bulan' => null])];
        }
        if ($filter['bulan'] !== null) {
            $jalur[] = [self::NAMA_BULAN[$filter['bulan']] ?? (string) $filter['bulan'], null];
        }

        // Drill-down wilayah: klik batang kecamatan -> kelurahan -> alamat.
        $drillWilayah = [];
        $jalurWilayah = [];
        if ($cfg['wilayah'] ?? false) {
            foreach ($data['extra'] as $e) {
                $drillWilayah[] = $e->nama === 'Belum dipetakan' ? null : match ($data['tingkatWilayah']) {
                    'kecamatan' => $link(['kec' => $e->nama, 'kel' => null]),
                    'kelurahan' => $link(['kel' => $e->nama]),
                    default => null,
                };
            }
            $jalurWilayah = [['Semua kecamatan', $filter['kec'] === null ? null : $link(['kec' => null, 'kel' => null])]];
            if ($filter['kec'] !== null) {
                $jalurWilayah[] = [$filter['kec'], $filter['kel'] === null ? null : $link(['kel' => null])];
            }
            if ($filter['kel'] !== null) {
                $jalurWilayah[] = [$filter['kel'], null];
            }
        }
                        // Insight otomatis, berbeda untuk tiap tab DW dan ikut filter yang dipilih.
        $insight = [];
        try {
            $q = $this->dasar($cfg, $filter);

            if ($tab === 'lowongan') {
                $r = $q->selectRaw('k.nama_keahlian, SUM(f.jumlah_pekerja) butuh, SUM(f.jumlah_terisi) terisi')
                    ->groupBy('k.nama_keahlian')
                    ->havingRaw('SUM(f.jumlah_pekerja) > 0')
                    ->orderByRaw('SUM(f.jumlah_terisi) / SUM(f.jumlah_pekerja)')
                    ->first();
                if ($r) {
                    $persen = round(100 * $r->terisi / $r->butuh);
                    $insight[] = "Keterisian terendah: {$r->nama_keahlian}, baru {$r->terisi} dari {$r->butuh} pekerja terisi ({$persen}%). Prioritaskan sosialisasi atau pelatihan untuk keahlian ini.";
                }
            } elseif ($tab === 'upah') {
                $per = $q->selectRaw('k.nama_keahlian, ROUND(AVG(f.upah)) rata')
                    ->groupBy('k.nama_keahlian')
                    ->orderByDesc('rata')
                    ->get();
                if ($per->isNotEmpty()) {
                    $atas = $per->first();
                    $bawah = $per->last();
                    $upahAtas = 'Rp'.number_format($atas->rata, 0, ',', '.');
                    $upahBawah = 'Rp'.number_format($bawah->rata, 0, ',', '.');
                    $insight[] = "Rata-rata upah tertinggi: {$atas->nama_keahlian} ({$upahAtas} per orang).";
                    if ($per->count() > 1) {
                        $insight[] = "Rata-rata upah terendah: {$bawah->nama_keahlian} ({$upahBawah} per orang).";
                    }
                }
            } else {
                $r = $q->selectRaw('k.nama_keahlian, ROUND(AVG(f.skor), 2) rata, COUNT(*) jumlah')
                    ->groupBy('k.nama_keahlian')
                    ->orderBy('rata')
                    ->first();
                if ($r) {
                    $skor = number_format($r->rata, 2, ',', '.');
                    $insight[] = "Rata-rata skor terendah: {$r->nama_keahlian} ({$skor} dari 5, dari {$r->jumlah} rating). Perlu evaluasi kualitas layanan pada keahlian ini.";
                }
            }
        } catch (Throwable) {
        }
        return view('admin.dashboard-dw', array_merge($data, [
            'drillWilayah' => $drillWilayah,
            'insight' => $insight,
            'jalurWilayah' => $jalurWilayah,
            'dwError' => false,
            'daftarDw' => self::DW,
            'tab' => $tab,
            'cfg' => $cfg,
            'filter' => $filter,
            'level' => $level,
            'link' => $link,
            'drill' => $drill,
            'jalur' => $jalur,
            'adaFilter' => collect($filter)->filter(fn ($v) => $v !== null)->isNotEmpty(),
        ]));
    }

    /** @return array<string,mixed> */
    private function ambilData(array $cfg, array $filter, string $level): array
    {
        $ukuranSql = $this->ukuranSql($cfg);

        // KPI: total pada irisan yang dipilih.
        $kpi = $this->dasar($cfg, $filter)->selectRaw($ukuranSql)->first();

        // Seri waktu menurut tingkat drill-down.
        $labelSql = match ($level) {
            'tahun' => 'w.tahun AS nilai, CAST(w.tahun AS CHAR) AS label',
            'bulan' => 'w.bulan AS nilai, w.nama_bulan AS label',
            default => 'DATE_FORMAT(w.tanggal, "%Y-%m-%d") AS nilai, DATE_FORMAT(w.tanggal, "%d/%m") AS label',
        };
        $urut = match ($level) {
            'tahun' => 'w.tahun',
            'bulan' => 'w.bulan',
            default => 'w.tanggal',
        };
        $seri = $this->dasar($cfg, $filter)
            ->selectRaw($labelSql.', '.$ukuranSql)
            ->groupByRaw($urut.', label, nilai')
            ->orderByRaw($urut)
            ->get();

        // Per keahlian (dan per arah untuk rating).
        $perArah = $cfg['fact'] === 'fact_rating';
        $q = $this->dasar($cfg, $filter)->selectRaw('k.nama_keahlian AS nama, '.$ukuranSql);
        if ($perArah) {
            $q->join('dim_arah_rating as a', 'a.arah_key', '=', 'f.arah_key')
                ->selectRaw('a.deskripsi AS arah')
                ->groupBy('k.keahlian_key', 'k.nama_keahlian', 'a.arah_key', 'a.deskripsi')
                ->orderBy('k.nama_keahlian')->orderBy('a.arah_key');
        } else {
            $q->groupBy('k.keahlian_key', 'k.nama_keahlian')
                ->orderByRaw($cfg['ukuran'][$cfg['utama']][1].' DESC')->orderBy('k.nama_keahlian');
        }
        $ahli = $q->get();

        // Dimensi tambahan: lokasi (DW1) atau arah rating (DW3).
        $extra = collect();
        $extraOpsi = collect();
        if ($cfg['extra']) {
            $e = $cfg['extra'];
            $extra = $this->dasar($cfg, $filter)
                ->join($e['tabel'].' as x', 'x.'.$e['kunci'], '=', 'f.'.$e['kunci'])
                ->selectRaw('x.'.$e['nama'].' AS nama, '.$ukuranSql)
                ->groupBy('x.'.$e['kunci'], 'x.'.$e['nama'])
                ->orderByRaw($cfg['ukuran'][$cfg['utama']][1].' DESC')
                ->limit(10)
                ->get();
            $extraOpsi = DB::connection('dw')->table($e['tabel'])
                ->select([$e['kunci'].' AS id', $e['nama'].' AS nama'])
                ->orderBy($e['nama'])->get();
        }

        // Lokasi berhierarki (DW1): tingkat mengikuti filter yang dipilih.
        $tingkatWilayah = null;
        $kecOpsi = collect();
        $kelOpsi = collect();
        if ($cfg['wilayah'] ?? false) {
            $tingkatWilayah = $filter['kel'] !== null ? 'alamat' : ($filter['kec'] !== null ? 'kelurahan' : 'kecamatan');
            $kolomWilayah = ['kecamatan' => 'wil.kecamatan', 'kelurahan' => 'wil.kelurahan', 'alamat' => 'x.nama_lokasi'][$tingkatWilayah];
            $extra = $this->dasar($cfg, $filter)
                ->join('dim_lokasi as x', 'x.lokasi_key', '=', 'f.lokasi_key')
                ->selectRaw("COALESCE($kolomWilayah, 'Belum dipetakan') AS nama, ".$ukuranSql)
                ->groupBy($kolomWilayah)
                ->orderByRaw($cfg['ukuran'][$cfg['utama']][1].' DESC')
                ->limit(15)
                ->get();
            $wilayahTerpetakan = $this->dasar($cfg, array_replace($filter, ['kec' => null, 'kel' => null]))
                ->whereNotNull('wil.kecamatan');
            $kecOpsi = (clone $wilayahTerpetakan)->distinct()->orderBy('wil.kecamatan')->pluck('wil.kecamatan');
            if ($filter['kec'] !== null) {
                $kelOpsi = $wilayahTerpetakan->where('wil.kecamatan', $filter['kec'])->whereNotNull('wil.kelurahan')
                    ->distinct()->orderBy('wil.kelurahan')->pluck('wil.kelurahan');
            }
        }

        // Pilihan filter.
        $dasarTanpaFilter = fn () => DB::connection('dw')->table($cfg['fact'].' as f')
            ->join('dim_waktu as w', 'w.waktu_key', '=', 'f.waktu_key');
        $tahunOpsi = $dasarTanpaFilter()->distinct()->orderBy('w.tahun')->pluck('w.tahun');
        $bulanOpsi = collect();
        if ($filter['tahun'] !== null) {
            $bulanOpsi = $dasarTanpaFilter()->where('w.tahun', $filter['tahun'])
                ->select('w.bulan')->distinct()->orderBy('w.bulan')->pluck('w.bulan')
                ->map(fn ($b) => ['id' => (int) $b, 'nama' => self::NAMA_BULAN[(int) $b] ?? (string) $b]);
        }
        $ahliOpsi = DB::connection('dw')->table('dim_keahlian')
            ->select(['keahlian_key AS id', 'nama_keahlian AS nama'])->orderBy('nama_keahlian')->get();

        return [
            'kpi' => $kpi,
            'seri' => $seri,
            'ahli' => $ahli,
            'perArah' => $perArah,
            'extra' => $extra,
            'extraOpsi' => $extraOpsi,
            'tingkatWilayah' => $tingkatWilayah,
            'kecOpsi' => $kecOpsi,
            'kelOpsi' => $kelOpsi,
            'tahunOpsi' => $tahunOpsi,
            'bulanOpsi' => $bulanOpsi,
            'ahliOpsi' => $ahliOpsi,
            'sumber' => $cfg['fact'],
        ];
    }

    /** Kueri dasar: fakta + waktu + keahlian, dengan semua filter (slice/dice) dipasang. */
    private function dasar(array $cfg, array $filter): Builder
    {
        $q = DB::connection('dw')->table($cfg['fact'].' as f')
            ->join('dim_waktu as w', 'w.waktu_key', '=', 'f.waktu_key')
            ->join('dim_keahlian as k', 'k.keahlian_key', '=', 'f.keahlian_key');

        if ($filter['tahun'] !== null) {
            $q->where('w.tahun', $filter['tahun']);
        }
        if ($filter['bulan'] !== null) {
            $q->where('w.bulan', $filter['bulan']);
        }
        if ($filter['keahlian'] !== null) {
            $q->where('f.keahlian_key', $filter['keahlian']);
        }
        if ($filter['extra'] !== null && $cfg['extra']) {
            $q->where('f.'.$cfg['extra']['kunci'], $filter['extra']);
        }
        if ($cfg['wilayah']) {
            $q->leftJoinSub($cfg['wilayah'], 'wil', 'wil.id_pekerjaan', '=', 'f.id_pekerjaan');
            if ($filter['kec'] !== null) {
                $q->where('wil.kecamatan', $filter['kec']);
            }
            if ($filter['kel'] !== null) {
                $q->where('wil.kelurahan', $filter['kel']);
            }
        }

        return $q;
    }

    private function wilayahLowongan(): ?Builder
    {
        $operasional = DB::connection();
        $dw = DB::connection('dw');

        if (! in_array($operasional->getDriverName(), ['mysql', 'mariadb'], true)
            || $operasional->getConfig('host') !== $dw->getConfig('host')
            || (string) $operasional->getConfig('port') !== (string) $dw->getConfig('port')
            || (string) $operasional->getConfig('unix_socket') !== (string) $dw->getConfig('unix_socket')) {
            return null;
        }

        $schema = $operasional->getDatabaseName();
        $wilayah = $dw->table($schema.'.pekerjaan as p')
            ->join($schema.'.kecamatan as kec', 'kec.id_kecamatan', '=', 'p.id_kecamatan')
            ->join($schema.'.kelurahan as kel', function ($join): void {
                $join->on('kel.id_kelurahan', '=', 'p.id_kelurahan')
                    ->on('kel.id_kecamatan', '=', 'kec.id_kecamatan');
            })
            ->select(['p.id_pekerjaan', 'kec.nama as kecamatan', 'kel.nama as kelurahan']);

        // Filter tetap tampil selama struktur wilayah ada, walau belum ada lowongan yang terpetakan.
        $skema = $operasional->getSchemaBuilder();
        $lengkap = $skema->hasTable('kecamatan') && $skema->hasTable('kelurahan')
            && $skema->hasColumn('pekerjaan', 'id_kecamatan') && $skema->hasColumn('pekerjaan', 'id_kelurahan');

        return $lengkap ? $wilayah : null;
    }

    private function ukuranSql(array $cfg): string
    {
        $bagian = [];
        foreach ($cfg['ukuran'] as $kolom => [, $sql]) {
            $bagian[] = $sql.' AS '.$kolom;
        }

        return implode(', ', $bagian);
    }

    private function teks(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }
        $nilai = trim($nilai);

        return $nilai === '' ? null : mb_substr($nilai, 0, 80);
    }

    private function angka(mixed $nilai): ?int
    {
        return is_scalar($nilai) && preg_match('/^\d{1,9}$/', (string) $nilai) ? (int) $nilai : null;
    }

    /** @return array<string,mixed> */
    private function tanpaTab(array $dasar): array
    {
        unset($dasar['tab']);

        return $dasar;
    }
}
