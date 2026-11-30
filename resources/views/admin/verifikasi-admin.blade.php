@extends('admin.layout')
@section('title', 'Verifikasi Admin')
@section('content')
<div class="panel">
    <div class="toolbar">
        <span class="muted">Setujui atau tolak akun admin yang mendaftar. Hanya super admin yang bisa mengakses halaman ini.</span>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>ID</th><th>Nama</th><th>Email</th><th>Tanggal Bergabung</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($admins as $admin)
                <tr>
                    <td>{{ $admin->id_admin }}</td>
                    <td>{{ $admin->nama }}</td>
                    <td>{{ $admin->email }}</td>
                    <td>{{ $admin->tanggal_bergabung }}</td>
                    <td><span class="badge {{ $admin->status_verifikasi === 'terverifikasi' ? 'badge-aktif' : '' }}">{{ ucfirst($admin->status_verifikasi) }}</span></td>
                    <td>
                        <div class="actions">
                            @if($admin->status_verifikasi !== 'terverifikasi')
                                <form action="{{ route('admin.verifikasi-admin.keputusan', $admin) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="keputusan" value="terverifikasi">
                                    <button type="submit" class="btn btn-sm">Verifikasi</button>
                                </form>
                            @endif
                            @if($admin->status_verifikasi !== 'ditolak')
                                <form action="{{ route('admin.verifikasi-admin.keputusan', $admin) }}" method="POST" onsubmit="return confirm('Tolak admin ini?')">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="keputusan" value="ditolak">
                                    <button type="submit" class="btn btn-sm btn-danger">{{ $admin->status_verifikasi === 'terverifikasi' ? 'Cabut' : 'Tolak' }}</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">Belum ada admin lain.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
