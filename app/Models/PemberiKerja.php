<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PemberiKerja extends Model
{
    use HasFactory;

    protected $table = 'pemberi_kerja';

    protected $primaryKey = 'id_pemberi';

    public $timestamps = false;

    protected $fillable = [
        'alasan_penolakan',
        'nik',
        'file_ktp',
        'nama',
        'alamat',
        'id_kecamatan',
        'id_kelurahan',
        'no_telpon',
        'email',
        'password',
        'foto_profil',
        'status_verifikasi',
        'status_akun',
        'id_admin',
        'tanggal_daftar',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
}
