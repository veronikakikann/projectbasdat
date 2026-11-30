<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Verifikasi akun admin oleh super admin (dipasang di grup route superadmin).
 */
class VerifikasiAdminController extends Controller
{
    public function index(): View
    {
        $admins = Admin::where('peran', 'admin')
            ->orderByRaw("FIELD(status_verifikasi, 'menunggu', 'ditolak', 'terverifikasi')")
            ->orderBy('id_admin')
            ->get();

        return view('admin.verifikasi-admin', compact('admins'));
    }

    public function keputusan(Request $request, Admin $admin): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => 'required|in:terverifikasi,ditolak',
        ]);

        if ($admin->peran === 'super_admin') {
            return back()->with('error', 'Status super admin tidak bisa diubah.');
        }

        $admin->update(['status_verifikasi' => $data['keputusan']]);

        $pesan = $data['keputusan'] === 'terverifikasi'
            ? "Admin {$admin->nama} diverifikasi."
            : "Admin {$admin->nama} ditolak.";

        return back()->with('success', $pesan);
    }
}
