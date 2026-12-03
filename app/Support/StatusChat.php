<?php

namespace App\Support;

use App\Models\Lamaran;
use App\Models\Notifikasi;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StatusChat
{
    public static function percakapan(string $role, int $userId): EloquentBuilder
    {
        return Lamaran::whereIn('lamaran.status_lamaran', ['diterima', 'selesai'])
            ->when(
                $role === 'pemberi_kerja',
                fn ($query) => $query->whereHas('pekerjaan', fn ($job) => $job->where('id_pemberi', $userId)),
                fn ($query) => $query->where('lamaran.id_pencari', $userId)
            );
    }

    public static function belumDibaca(string $role): Builder
    {
        return DB::table('pesan_lamaran')->where('peran_pengirim', '!=', $role)->whereNull('dibaca_pada');
    }

    public static function ringkasan(string $role, int $userId): array
    {
        $perChat = self::belumDibaca($role)
            ->whereIn('id_lamaran', self::percakapan($role, $userId)->select('lamaran.id_lamaran'))
            ->selectRaw('id_lamaran, COUNT(*) as jumlah')->groupBy('id_lamaran')->pluck('jumlah', 'id_lamaran');

        return [
            'chat' => (int) $perChat->sum(),
            'per_chat' => (object) $perChat->all(),
            'notifikasi' => Notifikasi::where('tipe_user', $role)->where('id_user', $userId)->where('status_baca', false)->count(),
        ];
    }

    public static function baca(Lamaran $lamaran, string $role, int $userId, array $pesanIds): void
    {
        if ($pesanIds === []) {
            return;
        }

        DB::transaction(function () use ($lamaran, $role, $userId, $pesanIds): void {
            $ids = DB::table('pesan_lamaran')->where('id_lamaran', $lamaran->getKey())
                ->where('peran_pengirim', '!=', $role)->whereIn('id_pesan', $pesanIds)
                ->pluck('id_pesan');

            self::belumDibaca($role)->where('id_lamaran', $lamaran->getKey())->whereIn('id_pesan', $ids)
                ->update(['dibaca_pada' => now()]);
            Notifikasi::where('tipe_user', $role)->where('id_user', $userId)->where('status_baca', false)
                ->whereIn('kunci_aktivitas', $ids->map(fn ($id) => 'chat:'.$id))->update(['status_baca' => true]);
        });
    }
}
