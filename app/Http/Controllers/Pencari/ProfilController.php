<?php

namespace App\Http\Controllers\Pencari;

use App\Http\Controllers\Controller;
use App\Models\PencariKerja;
use App\Models\Rating;
use App\Support\ProfileUpdate;
use App\Support\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilController extends Controller
{
    public function show()
    {
        $pencari = $this->user();

        $penilaian = Rating::where('arah_rating', 'pemberi_ke_pekerja')
            ->where('penerima_rating', $pencari->getKey());
        $stat = (clone $penilaian)->selectRaw('AVG(skor) as rata, COUNT(*) as jumlah')->first();
        $ulasan = $penilaian->with('lamaran.pekerjaan.pemberiKerja')
            ->orderByDesc('tanggal_rating')->orderByDesc('id_rating')->limit(5)->get();

        return view('pencari.profil.show', compact('pencari', 'stat', 'ulasan'));
    }

    public function edit()
    {
        $pencari = $this->user();

        return view(
            'pencari.profil.edit',
            compact('pencari')
        );
    }

    public function update(Request $request): RedirectResponse
    {
        $pencari = $this->user();

        $data = $request->validate(
            [
                'nama' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'alamat' => [
                    'required',
                    'string',
                    'max:500',
                ],

                ...Wilayah::rules($request),

                'no_telpon' => [
                    'required',
                    'string',
                    'max:15',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:100',

                    Rule::unique(
                        'pencari_kerja',
                        'email'
                    )->ignore(
                        $pencari->id_pencari,
                        'id_pencari'
                    ),

                    Rule::unique(
                        'pemberi_kerja',
                        'email'
                    ),

                    Rule::unique(
                        'admin',
                        'email'
                    ),
                ],

                /*
                 * Koordinat dikirim otomatis dari map.
                 */
                'latitude' => [
                    'required',
                    'numeric',
                    'between:-90,90',
                ],

                'longitude' => [
                    'required',
                    'numeric',
                    'between:-180,180',
                ],

                'foto_profil' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',

                'password' => [
                    'nullable',
                    'string',
                    'min:8',
                    'regex:/[a-zA-Z]/',
                    'regex:/[0-9]/',
                    'confirmed',
                ],
            ],
            [
                'latitude.required' => 'Pilih titik lokasi pada peta.',

                'latitude.numeric' => 'Koordinat latitude tidak valid.',

                'latitude.between' => 'Koordinat latitude tidak valid.',

                'longitude.required' => 'Pilih titik lokasi pada peta.',

                'longitude.numeric' => 'Koordinat longitude tidak valid.',

                'longitude.between' => 'Koordinat longitude tidak valid.',

                'password.min' => 'Password minimal 8 karakter.',

                'password.regex' => 'Password harus mengandung huruf dan angka.',

                'password.confirmed' => 'Konfirmasi password tidak sama.',
            ]
        );

        ProfileUpdate::save($pencari, $request, $data);

        session([
            'user_name' => $pencari->nama,
        ]);

        return redirect()
            ->route('pencari.profil')
            ->with(
                'success',
                'Profil berhasil diperbarui.'
            );
    }

    public function foto(): StreamedResponse
    {
        return ProfileUpdate::photo($this->user()->foto_profil);
    }

    private function user(): PencariKerja
    {
        return PencariKerja::findOrFail(
            session('user_id')
        );
    }
}
