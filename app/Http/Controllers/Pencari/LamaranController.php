<?php

namespace App\Http\Controllers\Pencari;

use App\Http\Controllers\Controller;
use App\Models\Lamaran;
use App\Models\Notifikasi;
use App\Models\Pekerjaan;
use App\Models\PencariKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LamaranController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = [
            'menunggu' => 'Diajukan',
            'diterima' => 'Diterima',
            'berjalan' => 'Berjalan',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];
        $status = $request->query('status');
        $status = is_string($status) && isset($tabs[$status]) ? $status : null;
        $idPencari = session('user_id');

        $lamaran = Lamaran::with([
            'pekerjaan.keahlian',
            'pekerjaan.pemberiKerja',
            'buktiPenyelesaian',
            'rating',
        ])
            ->where(
                'id_pencari',
                $idPencari
            )
            ->when($status, function ($query) use ($status): void {
                $query->where('status_lamaran', $status === 'berjalan' ? 'diterima' : $status);

                if (in_array($status, ['diterima', 'berjalan'], true)) {
                    $query->whereHas('pekerjaan', fn ($job) => $job->where(
                        'status_pekerjaan',
                        $status === 'berjalan' ? '=' : '!=',
                        'sedang_dikerjakan'
                    ));
                }
            })
            ->orderByDesc(
                'tanggal_submit'
            )
            ->get();

        return view(
            'pencari.lamaran.index',
            compact('lamaran', 'status', 'tabs')
        );
    }

    public function store(
        Request $request,
        Pekerjaan $pekerjaan
    ) {
        $idPencari = session('user_id');

        $pencari = PencariKerja::find(
            $idPencari
        );

        if (! $pencari) {
            return redirect()
                ->route('login')
                ->with(
                    'error',
                    'Silakan login sebagai Pencari Kerja.'
                );
        }

        $error = DB::transaction(
            function () use (
                $pekerjaan,
                $idPencari,
                $pencari
            ) {
                $pekerjaan = Pekerjaan::lockForUpdate()
                    ->findOrFail(
                        $pekerjaan->id_pekerjaan
                    );

                if (
                    $pekerjaan->status_pekerjaan
                    !== 'tersedia'
                ) {
                    return 'Pekerjaan sudah tidak tersedia.';
                }

                $sudahMelamar = Lamaran::where(
                    'id_pekerjaan',
                    $pekerjaan->id_pekerjaan
                )
                    ->where(
                        'id_pencari',
                        $idPencari
                    )
                    ->exists();

                if ($sudahMelamar) {
                    return 'Kamu sudah melamar pekerjaan ini.';
                }

                $keahlianSesuai = $pencari->keahlianTerverifikasi()
                    ->where('keahlian.id_keahlian', $pekerjaan->id_keahlian)
                    ->lockForUpdate()->first();

                if (! $keahlianSesuai) {
                    return 'Kamu hanya bisa melamar lowongan yang sesuai dengan keahlian terverifikasi.';
                }

                $jumlahDiterima = Lamaran::where(
                    'id_pekerjaan',
                    $pekerjaan->id_pekerjaan
                )
                    ->whereIn(
                        'status_lamaran',
                        [
                            'diterima',
                            'selesai',
                        ]
                    )
                    ->count();

                if (
                    $jumlahDiterima
                    >= $pekerjaan->jumlah_pekerja
                ) {
                    return 'Kuota pekerja sudah penuh.';
                }

                $lamaran = Lamaran::create([
                    'id_pekerjaan' => $pekerjaan->id_pekerjaan,

                    'id_pencari' => $idPencari,

                    'status_lamaran' => 'menunggu',

                    'tanggal_submit' => now(),
                ]);

                /*
                 * Notifikasi untuk Pemberi Kerja
                 * saat ada lamaran baru.
                 */
                Notifikasi::kirim(
                    $pekerjaan->id_pemberi,
                    'pemberi_kerja',
                    $pencari->nama
                    .' mengajukan lamaran untuk pekerjaan "'
                    .$pekerjaan->nama_pekerjaan
                    .'".',
                    route('pemberi.pelamar.index', $pekerjaan, false).'#lamaran-'.$lamaran->getKey(),
                    'lamaran:diajukan:'.$lamaran->getKey()
                );

                return null;
            }
        );

        if ($error) {
            return back()
                ->with(
                    'error',
                    $error
                );
        }

        return redirect()
            ->route('pencari.lamaran-saya')
            ->with(
                'success',
                'Lamaran berhasil dikirim.'
            );
    }

    public function batalkan(
        Lamaran $lamaran
    ): RedirectResponse {
        abort_unless(
            (int) $lamaran->id_pencari
            ===
            (int) session('user_id'),
            403
        );

        $error = DB::transaction(
            function () use (
                $lamaran
            ): ?string {
                $pekerjaan = Pekerjaan::lockForUpdate()
                    ->findOrFail(
                        $lamaran->id_pekerjaan
                    );

                $current = Lamaran::lockForUpdate()
                    ->findOrFail(
                        $lamaran->id_lamaran
                    );

                abort_unless(
                    (int) $current->id_pencari
                    ===
                    (int) session('user_id'),
                    403
                );

                if (
                    $current->status_lamaran
                    !== 'menunggu'
                ) {
                    return 'Lamaran yang sudah diproses tidak dapat dibatalkan.';
                }

                $pencari = PencariKerja::find(
                    $current->id_pencari
                );

                $namaPencari = $pencari
                    ? $pencari->nama
                    : 'Pencari Kerja';

                /*
                 * Simpan notifikasi sebelum lamaran dihapus.
                 */
                Notifikasi::kirim(
                    $pekerjaan->id_pemberi,
                    'pemberi_kerja',
                    $namaPencari
                    .' membatalkan lamaran untuk pekerjaan "'
                    .$pekerjaan->nama_pekerjaan
                    .'".',
                    route('pemberi.pelamar.index', $pekerjaan, false)
                );

                $current->delete();

                return null;
            }
        );

        return $error
            ? back()->with(
                'error',
                $error
            )
            : back()->with(
                'success',
                'Lamaran berhasil dibatalkan.'
            );
    }
}
