<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function showLogin(Request $request): View
    {
        $candidate = $request->session()->get('pengajuan_ulang_akun');
        $account = $this->rejectedAccount($candidate)?->first();

        return view('login', ['akunDitolak' => $account]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'role' => 'required|in:admin,pemberi_kerja,pencari_kerja',
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $request->session()->forget('pengajuan_ulang_akun');
        $role = $request->role;

        // =========================================================
        // LOGIN ADMIN
        // =========================================================
        if ($role === 'admin') {

            $user = DB::table('admin')
                ->where('email', $request->email)
                ->first();

            if (
                $user &&
                Hash::check($request->password, $user->password)
            ) {
                if ($user->status_verifikasi === 'menunggu') {
                    return back()->withInput($request->except('password'))
                        ->with('error', 'Akun admin kamu masih menunggu verifikasi super admin.');
                }

                if ($user->status_verifikasi !== 'terverifikasi') {
                    return back()->withInput($request->except('password'))
                        ->with('error', 'Akun admin kamu tidak disetujui super admin.');
                }

                // Regenerasi session setelah login berhasil
                $request->session()->regenerate();

                session([
                    'login' => true,
                    'role' => 'admin',
                    'user_id' => $user->id_admin,
                    'user_name' => $user->nama,
                    'admin_peran' => $user->peran,
                ]);

                return redirect()
                    ->route('admin.dashboard');
            }
        }

        // =========================================================
        // LOGIN PEMBERI KERJA
        // =========================================================
        if ($role === 'pemberi_kerja') {

            $user = DB::table('pemberi_kerja')
                ->where('email', $request->email)
                ->first();

            // Cek apakah email ada di database
            if (! $user) {
                return back()
                    ->withErrors(['email' => 'Email belum terdaftar sebagai pemberi kerja.'])
                    ->withInput($request->except('password'));
            }

            // Cek apakah password cocok
            if (! Hash::check($request->password, $user->password)) {
                return back()
                    ->withErrors(['password' => 'Password yang kamu masukkan salah.'])
                    ->withInput($request->except('password'));
            }

            // Cek status verifikasi admin
            if ($user->status_verifikasi === 'menunggu') {
                return back()->withInput($request->except('password'))
                    ->with('error', 'Akun kamu masih menunggu verifikasi admin.');
            }

            if ($user->status_verifikasi === 'ditolak' && $user->status_akun === 'aktif') {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->put('pengajuan_ulang_akun', ['role' => $role, 'id' => $user->id_pemberi]);

                return redirect()->route('login');
            }

            if ($user->status_verifikasi !== 'terverifikasi') {
                return back()->withInput($request->except('password'))
                    ->with('error', 'Verifikasi akun belum disetujui.');
            }

            // Cek status akun
            if ($user->status_akun !== 'aktif') {
                return back()->withInput($request->except('password'))
                    ->with('error', 'Akun sedang dinonaktifkan.');
            }

            // Regenerasi session setelah semua pengecekan lolos
            $request->session()->regenerate();

            // SIMPAN SESSION LOGIN
            $request->session()->put('login', true);
            $request->session()->put('role', 'pemberi_kerja');
            $request->session()->put('user_id', $user->id_pemberi); // Sesuaikan dengan nama ID di database
            $request->session()->put('user_name', $user->nama);

            return redirect()->route('pemberi.dashboard');
        }

        // =========================================================
        // LOGIN PENCARI KERJA
        // =========================================================
        if ($role === 'pencari_kerja') {

            $user = DB::table('pencari_kerja')
                ->where('email', $request->email)
                ->first();

            // Cek apakah email ada di database
            if (! $user) {
                return back()
                    ->withErrors(['email' => 'Email belum terdaftar sebagai pencari kerja.'])
                    ->withInput($request->except('password'));
            }

            // Cek apakah password cocok
            if (! Hash::check($request->password, $user->password)) {
                return back()
                    ->withErrors(['password' => 'Password yang kamu masukkan salah.'])
                    ->withInput($request->except('password'));
            }

            // Cek status verifikasi admin
            if ($user->status_verifikasi === 'menunggu') {
                return back()->withInput($request->except('password'))
                    ->with('error', 'Akun kamu masih menunggu verifikasi admin.');
            }

            if ($user->status_verifikasi === 'ditolak' && $user->status_akun === 'aktif') {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->put('pengajuan_ulang_akun', ['role' => $role, 'id' => $user->id_pencari]);

                return redirect()->route('login');
            }

            if ($user->status_verifikasi !== 'terverifikasi') {
                return back()->withInput($request->except('password'))
                    ->with('error', 'Verifikasi akun belum disetujui.');
            }

            // Cek status akun
            if ($user->status_akun !== 'aktif') {
                return back()->withInput($request->except('password'))
                    ->with('error', 'Akun sedang dinonaktifkan.');
            }

            // Regenerasi session setelah semua pengecekan lolos
            $request->session()->regenerate();

            // SIMPAN SESSION LOGIN
            $request->session()->put('login', true);
            $request->session()->put('role', 'pencari_kerja');
            $request->session()->put('user_id', $user->id_pencari); // Sesuaikan dengan nama ID di database
            $request->session()->put('user_name', $user->nama);

            return redirect()->route('pencari.dashboard');
        }

        // =========================================================
        // LOGIN GAGAL
        // =========================================================
        return back()
            ->withInput($request->except('password'))
            ->with(
                'error',
                'Email, password, atau role tidak sesuai.'
            );
    }

    public function ajukanUlang(Request $request): RedirectResponse
    {
        $candidate = $request->session()->pull('pengajuan_ulang_akun');
        $updated = $this->rejectedAccount($candidate)?->update([
            'status_verifikasi' => 'menunggu',
            'alasan_penolakan' => null,
            'id_admin' => null,
        ]);

        return redirect()->route('login')->with(
            $updated ? 'success' : 'error',
            $updated ? 'Akun diajukan kembali dan menunggu verifikasi admin.' : 'Untuk mengajukan ulang, masukkan kembali email dan password akun.',
        );
    }

    private function rejectedAccount(?array $candidate): ?Builder
    {
        [$table, $key] = match ($candidate['role'] ?? null) {
            'pemberi_kerja' => ['pemberi_kerja', 'id_pemberi'],
            'pencari_kerja' => ['pencari_kerja', 'id_pencari'],
            default => [null, null],
        };

        if ($table === null) {
            return null;
        }

        return DB::table($table)->where($key, $candidate['id'])
            ->where('status_verifikasi', 'ditolak')
            ->where('status_akun', 'aktif');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login');
    }
}
