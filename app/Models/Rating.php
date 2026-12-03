<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    use HasFactory;

    protected $table = 'rating';

    protected $primaryKey = 'id_rating';

    public $timestamps = false;

    protected $fillable = [
        'id_lamaran',
        'pemberi_rating',
        'penerima_rating',
        'arah_rating',
        'skor',
        'kategori_komentar',
        'tanggal_rating',
    ];

    protected $casts = [
        'tanggal_rating' => 'datetime',
    ];

    public function bisaDiedit(): bool
    {
        return $this->tanggal_rating->isSameDay(today());
    }

    public function lamaran()
    {
        return $this->belongsTo(Lamaran::class, 'id_lamaran', 'id_lamaran');
    }
}
