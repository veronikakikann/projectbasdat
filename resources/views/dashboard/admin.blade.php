@extends('admin.layout')
@section('title', 'Beranda')
@section('content')
@php
    $totalMenunggu = $menungguPencari + $menungguPemberi + $menungguKeahlian;
    $totalPengguna = $jumlahPencari + $jumlahPemberi;
    $persenPencari = $totalPengguna > 0 ? round($jumlahPencari / $totalPengguna * 100) : 0;
@endphp

<div class="bt-grid">

    {{-- Kartu tindakan utama --}}
    <div class="bt-banner bt-s7">
        <svg viewBox="0 0 300 200" aria-hidden="true">
            <path d="M10 150 C60 90 110 170 160 110 S250 70 290 100" stroke="#9ED5F4" stroke-width="2" fill="none" stroke-dasharray="4 5"/>
            <g fill="#55B4EA"><circle cx="60" cy="118" r="7"/><circle cx="160" cy="110" r="7"/></g>
            <circle cx="228" cy="86" r="7" fill="#FF8A5B"/>
        </svg>
        <div>
            <span class="bt-chip">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            <h1>Hai, {{ session('user_name', 'Admin') }}!</h1>
            <p>
                @if($totalMenunggu > 0)
                    Ada <strong>{{ $totalMenunggu }} data</strong> yang menunggu tindakanmu. Verifikasi sekarang agar pengguna bisa mulai memakai platform.
                @else
                    Semua data sudah terverifikasi. Tidak ada yang menunggu tindakan saat ini.
                @endif
            </p>
        </div>
        <div class="bt-banner__actions">
            <a href="{{ route('admin.verifikasi-keahlian') }}" class="bt-btn">Verifikasi Keahlian</a>
            <a href="{{ route('admin.dashboard-dw') }}" class="bt-btn bt-btn--line">Dashboard DW</a>
        </div>
    </div>

    {{-- Kartu angka --}}
    <div class="bt-s5 bt-tiles">
        <a href="{{ route('pencari_kerja.index') }}" class="bt-tile bt-tile--navy">
            <div class="bt-tile__label">Pencari kerja</div>
            <div class="bt-tile__num">{{ $jumlahPencari }}</div>
            <div class="bt-tile__note">Kelola akun &rarr;</div>
        </a>
        <a href="{{ route('pemberi_kerja.index') }}" class="bt-tile bt-tile--sky">
            <div class="bt-tile__label">Pemberi kerja</div>
            <div class="bt-tile__num">{{ $jumlahPemberi }}</div>
            <div class="bt-tile__note">Kelola akun &rarr;</div>
        </a>
        <a href="{{ route('admin.transaksi.index', 'pekerjaan') }}" class="bt-tile bt-tile--plain">
            <div class="bt-tile__label">Total lowongan</div>
            <div class="bt-tile__num">{{ $jumlahPekerjaan }}</div>
            <div class="bt-tile__note" style="color:#3D91C7">Pantau pekerjaan &rarr;</div>
        </a>
        <a href="{{ route('admin.transaksi.index', 'lamaran') }}" class="bt-tile bt-tile--accent">
            <div class="bt-tile__label">Total lamaran</div>
            <div class="bt-tile__num">{{ $jumlahLamaran }}</div>
            <div class="bt-tile__note" style="color:#3D91C7">Pantau lamaran &rarr;</div>
        </a>
    </div>

    {{-- Perlu tindakan --}}
    <div class="bt-card bt-s7">
        <div class="bt-head">
            <h2 class="bt-title">Perlu tindakan</h2>
        </div>
        <div class="bt-list">
            @if($totalMenunggu > 0)
                @if($menungguPencari > 0)
                    <a href="{{ route('pencari_kerja.index', ['status' => 'menunggu']) }}" class="bt-row">
                        <div class="bt-row__icon bt-row__icon--warn">{{ $menungguPencari }}</div>
                        <div><div class="bt-row__title">Pencari Kerja</div><div class="bt-row__desc">Menunggu verifikasi akun</div></div>
                        <span class="bt-pill bt-pill--warn">Periksa</span>
                    </a>
                @endif
                @if($menungguPemberi > 0)
                    <a href="{{ route('pemberi_kerja.index', ['status' => 'menunggu']) }}" class="bt-row">
                        <div class="bt-row__icon bt-row__icon--warn">{{ $menungguPemberi }}</div>
                        <div><div class="bt-row__title">Pemberi Kerja</div><div class="bt-row__desc">Menunggu verifikasi akun</div></div>
                        <span class="bt-pill bt-pill--warn">Periksa</span>
                    </a>
                @endif
                @if($menungguKeahlian > 0)
                    <a href="{{ route('admin.verifikasi-keahlian', ['status' => 'menunggu']) }}" class="bt-row">
                        <div class="bt-row__icon bt-row__icon--warn">{{ $menungguKeahlian }}</div>
                        <div><div class="bt-row__title">Keahlian</div><div class="bt-row__desc">Menunggu verifikasi bukti</div></div>
                        <span class="bt-pill bt-pill--warn">Periksa</span>
                    </a>
                @endif
            @else
                <div class="bt-empty">Semua sudah beres.</div>
            @endif
        </div>
    </div>

    {{-- Komposisi pengguna --}}
    <div class="bt-card bt-s5">
        <div class="bt-head"><h2 class="bt-title">Komposisi pengguna</h2></div>
        <div class="bt-donut">
            <div class="bt-donut__dial" role="img" aria-label="{{ $persenPencari }} persen pencari kerja"
                 style="background: conic-gradient(#12324A 0 {{ $persenPencari }}%, #55B4EA {{ $persenPencari }}% 100%)">
                <span>{{ $totalPengguna }}</span>
            </div>
            <div class="bt-legend">
                <div><i style="background:#12324A"></i><b>{{ $jumlahPencari }}</b> pencari kerja</div>
                <div><i style="background:#55B4EA"></i><b>{{ $jumlahPemberi }}</b> pemberi kerja</div>
            </div>
        </div>
    </div>

    {{-- Menu admin --}}
    <div class="bt-card bt-s6">
        <div class="bt-head"><h2 class="bt-title">Menu admin</h2></div>
        <div class="bt-links">
            <a href="{{ route('pencari_kerja.index', ['status' => 'menunggu']) }}" class="bt-quick">Verifikasi Pencari Kerja<small>Cek KTP &amp; data registrasi</small></a>
            <a href="{{ route('pemberi_kerja.index', ['status' => 'menunggu']) }}" class="bt-quick">Verifikasi Pemberi Kerja<small>Cek KTP &amp; data registrasi</small></a>
            <a href="{{ route('admin.verifikasi-keahlian', ['status' => 'menunggu']) }}" class="bt-quick">Verifikasi Keahlian<small>Tentukan kategori keahlian</small></a>
            <a href="{{ route('keahlian.index') }}" class="bt-quick">Data Keahlian<small>{{ $jumlahKeahlian }} keahlian terdaftar</small></a>
        </div>
    </div>

    {{-- Pantau transaksi --}}
    <div class="bt-card bt-s6">
        <div class="bt-head"><h2 class="bt-title">Pantau transaksi</h2></div>
        <div class="bt-links">
            <a href="{{ route('admin.transaksi.index', 'pekerjaan') }}" class="bt-quick">Pekerjaan<small>Data lowongan</small></a>
            <a href="{{ route('admin.transaksi.index', 'lamaran') }}" class="bt-quick">Lamaran<small>Proses melamar</small></a>
            <a href="{{ route('admin.transaksi.index', 'bukti') }}" class="bt-quick">Bukti Penyelesaian<small>Hasil kerja</small></a>
            <a href="{{ route('admin.transaksi.index', 'rating') }}" class="bt-quick">Rating<small>Penilaian</small></a>
            <a href="{{ route('admin.transaksi.index', 'notifikasi') }}" class="bt-quick">Notifikasi<small>Pesan sistem</small></a>
        </div>
    </div>

</div>
@endsection
