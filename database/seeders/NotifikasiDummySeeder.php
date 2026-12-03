<?php

namespace Database\Seeders;

use App\Models\Lamaran;
use App\Models\Notifikasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotifikasiDummySeeder extends Seeder
{
    public function run(): void
    {
        Lamaran::with(['pencariKerja', 'pekerjaan.pemberiKerja', 'rating'])
            ->whereHas('pencariKerja', fn ($query) => $query->where('nik', 'like', '9999%'))
            ->whereHas('pekerjaan.pemberiKerja', fn ($query) => $query->where('nik', 'like', '9999%'))
            ->chunkById(100, function ($lamaran): void {
                DB::transaction(function () use ($lamaran): void {
                    foreach ($lamaran as $item) {
                        $this->riwayatLamaran($item);
                        $this->riwayatChatDanRating($item);
                    }
                });
            }, 'id_lamaran');
    }

    private function riwayatLamaran(Lamaran $lamaran): void
    {
        $job = $lamaran->pekerjaan;
        $judul = '"'.$job->nama_pekerjaan.'"';
        $pelamar = $lamaran->pencariKerja->nama;
        $tanggal = $lamaran->tanggal_submit;
        $tautanPelamar = route('pemberi.pelamar.index', $job, false).'#lamaran-'.$lamaran->getKey();
        $pesanDiajukan = $pelamar.' mengajukan lamaran untuk pekerjaan '.$judul.'.';

        if (! $this->notifikasiLama((int) $job->id_pemberi, 'pemberi_kerja', $tautanPelamar, $pesanDiajukan)) {
            $this->simpan('lamaran:diajukan:'.$lamaran->getKey(), (int) $job->id_pemberi, 'pemberi_kerja',
                'Riwayat: '.$pesanDiajukan, $tautanPelamar, $tanggal);
        }

        $status = $lamaran->status_lamaran;
        if (! in_array($status, ['diterima', 'ditolak', 'selesai'], true)) {
            return;
        }

        $tautan = route('pekerjaan.show', $job, false);
        $pesan = match ($status) {
            'diterima' => 'Lamaranmu untuk '.$judul.' diterima!',
            'ditolak' => 'Lamaranmu untuk '.$judul.' ditolak.',
            'selesai' => 'Pembayaran untuk '.$judul.' telah dikonfirmasi. Kamu sekarang bisa memberi rating.',
        };
        $pesanLamaAda = $this->notifikasiLama((int) $lamaran->id_pencari, 'pencari_kerja', $tautan, $pesan)
            || ($status === 'ditolak' && $this->notifikasiLama(
                (int) $lamaran->id_pencari, 'pencari_kerja', $tautan, 'Lamaranmu untuk '.$judul.' ditolak karena ', true
            ));
        if ($pesanLamaAda) {
            return;
        }

        $ringkasan = 'Riwayat: lamaranmu untuk '.$judul.' tercatat '.$status.'.';
        if ($status === 'ditolak' && filled($lamaran->alasan_penolakan)) {
            $ringkasan .= ' Alasan: '.$lamaran->alasan_penolakan;
        }

        $this->simpan('lamaran:'.$status.':'.$lamaran->getKey(), (int) $lamaran->id_pencari, 'pencari_kerja',
            $ringkasan, $tautan, $status === 'selesai' ? ($lamaran->tanggal_selesai ?? $tanggal) : $tanggal);
    }

    private function riwayatChatDanRating(Lamaran $lamaran): void
    {
        $job = $lamaran->pekerjaan;
        $judul = '"'.$job->nama_pekerjaan.'"';

        foreach ($lamaran->rating as $rating) {
            $role = $rating->arah_rating === 'pemberi_ke_pekerja' ? 'pencari_kerja' : 'pemberi_kerja';
            $this->simpan('rating:'.$rating->getKey(), (int) $rating->penerima_rating, $role,
                'Riwayat: kamu menerima rating untuk '.$judul.'.',
                route($role === 'pencari_kerja' ? 'pencari.profil' : 'pemberi.profil.show', [], false),
                $rating->tanggal_rating->toDateTimeString());
        }

        if (! in_array($lamaran->status_lamaran, ['diterima', 'selesai'], true)) {
            return;
        }

        DB::table('pesan_lamaran')->where('id_lamaran', $lamaran->getKey())
            ->chunkById(100, function ($pesan) use ($lamaran, $job, $judul): void {
                foreach ($pesan as $message) {
                    $dariPemberi = $message->peran_pengirim === 'pemberi_kerja';
                    $nama = $dariPemberi ? $job->pemberiKerja->nama : $lamaran->pencariKerja->nama;
                    $this->simpan(
                        'chat:'.$message->id_pesan,
                        $dariPemberi ? (int) $lamaran->id_pencari : (int) $job->id_pemberi,
                        $dariPemberi ? 'pencari_kerja' : 'pemberi_kerja',
                        'Pesan dari '.$nama.' tentang '.$judul.'.',
                        route('lamaran.chat.show', $lamaran, false),
                        $message->dikirim_pada,
                        $message->dibaca_pada !== null,
                    );
                }
            }, 'id_pesan');
    }

    private function notifikasiLama(int $id, string $role, string $tautan, string $pesan, bool $awalan = false): bool
    {
        $query = Notifikasi::where('tipe_user', $role)->where('id_user', $id)
            ->where(fn ($target) => $target->whereNull('tautan')->orWhere('tautan', $tautan));

        if ($awalan) {
            return $query->where('isi_pesan', 'like', $pesan.'%')->exists();
        }

        return $query->where('isi_pesan', $pesan)->exists();
    }

    private function simpan(string $key, int $id, string $role, string $pesan, string $tautan, string $tanggal, bool $dibaca = true): void
    {
        Notifikasi::firstOrCreate(['kunci_aktivitas' => $key], [
            'id_user' => $id,
            'tipe_user' => $role,
            'isi_pesan' => $pesan,
            'tautan' => $tautan,
            'status_baca' => $dibaca,
            'tanggal' => $tanggal,
        ]);
    }
}
