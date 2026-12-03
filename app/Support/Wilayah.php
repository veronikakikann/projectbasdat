<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Pembantu wilayah administratif Kota Surabaya (kecamatan -> kelurahan).
 */
class Wilayah
{
    /**
     * Pohon wilayah untuk dropdown bertingkat:
     * [ ['id' => 1, 'nama' => 'Asemrowo', 'kelurahan' => [['id' => 1, 'nama' => '...'], ...]], ... ]
     */
    public static function pohon(): array
    {
        $kelurahan = DB::table('kelurahan')
            ->orderBy('nama')
            ->get(['id_kelurahan', 'id_kecamatan', 'nama'])
            ->groupBy('id_kecamatan');

        return DB::table('kecamatan')
            ->orderBy('nama')
            ->get(['id_kecamatan', 'nama'])
            ->map(fn ($k) => [
                'id' => (int) $k->id_kecamatan,
                'nama' => $k->nama,
                'kelurahan' => ($kelurahan[$k->id_kecamatan] ?? collect())
                    ->map(fn ($l) => ['id' => (int) $l->id_kelurahan, 'nama' => $l->nama])
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * Aturan validasi. Kelurahan harus milik kecamatan yang dipilih.
     */
    public static function rules(Request $request, bool $wajib = true): array
    {
        $idKecamatan = filter_var($request->input('id_kecamatan'), FILTER_VALIDATE_INT) ?: 0;

        return [
            'id_kecamatan' => [$wajib ? 'required' : 'required_with:id_kelurahan', 'nullable', 'integer', 'exists:kecamatan,id_kecamatan'],
            'id_kelurahan' => [
                $wajib ? 'required' : 'required_with:id_kecamatan',
                'nullable',
                'integer',
                Rule::exists('kelurahan', 'id_kelurahan')
                    ->where('id_kecamatan', $idKecamatan),
            ],
        ];
    }

    public static function pesan(): array
    {
        return [
            'id_kecamatan.required' => 'Pilih kecamatan.',
            'id_kecamatan.required_with' => 'Pilih kecamatan.',
            'id_kecamatan.exists' => 'Kecamatan tidak valid.',
            'id_kelurahan.required' => 'Pilih kelurahan.',
            'id_kelurahan.required_with' => 'Pilih kelurahan.',
            'id_kelurahan.exists' => 'Kelurahan tidak sesuai dengan kecamatan yang dipilih.',
        ];
    }
}
