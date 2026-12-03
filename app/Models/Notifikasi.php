<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'tipe_user',
        'isi_pesan',
        'tautan',
        'status_baca',
        'tanggal',
        'kunci_aktivitas',
    ];

    protected $casts = [
        'status_baca' => 'boolean',
        'tanggal' => 'datetime',
    ];

    // Cara pakai di controller mana pun:
    // Notifikasi::kirim(
    //     $idPemberi,
    //     'pemberi_kerja',
    //     'Ada pelamar baru ...'
    // );

    // Notifikasi::kirim(
    //     $idPencari,
    //     'pencari_kerja',
    //     'Lamaranmu diterima ...'
    // );

    public static function kirim(
        int $idUser,
        string $tipeUser,
        string $pesan,
        ?string $tautan = null,
        ?string $kunciAktivitas = null,
    ): self {
        return static::create([
            'id_user' => $idUser,
            'tipe_user' => $tipeUser,
            'isi_pesan' => $pesan,
            'tautan' => $tautan,
            'kunci_aktivitas' => $kunciAktivitas,
            'status_baca' => false,
            'tanggal' => now(),
        ]);
    }
}
