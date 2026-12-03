@extends('pencari.layout')

@section('title', 'Beranda')

@section('content')
<div class="bt-grid">

    {{-- Kartu foto --}}
    <div class="bt-hero bt-s7">
        <img src="{{ asset('img/landing/hero-1.jpg') }}" alt="Pekerja sedang bekerja">
        <div class="bt-hero__body">
            <span class="bt-chip">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            <h1>Hai, {{ $pencari->nama ?? session('user_name', 'Pekerja') }}!</h1>
            <p>
                Siap mencari cuan hari ini? Temukan lowongan yang cocok dengan keahlianmu dan mulai bekerja.
            </p>
            <a href="{{ route('pencari.cari-pekerjaan') }}" class="bt-btn">Cari Lowongan Sekarang</a>
        </div>
    </div>

    {{-- Kartu angka --}}
    <div class="bt-s5 bt-tiles">
        <a href="{{ route('pencari.cari-pekerjaan') }}" class="bt-tile bt-tile--navy">
            <div class="bt-tile__label">Lowongan tersedia</div>
            <div class="bt-tile__num">{{ $jumlahPekerjaanTersedia }}</div>
            <div class="bt-tile__note">sesuai keahlian terverifikasi</div>
        </a>
        <a href="{{ route('pencari.lamaran-saya') }}" class="bt-tile bt-tile--sky">
            <div class="bt-tile__label">Lamaran terkirim</div>
            <div class="bt-tile__num">{{ $totalLamaranTerkirim }}</div>
            <div class="bt-tile__note">Lihat lamaran &rarr;</div>
        </a>
        <a href="{{ route('keahlian_pencari_kerja.index') }}" class="bt-tile bt-tile--plain">
            <div class="bt-tile__label">Keahlian saya</div>
            <div class="bt-tile__note" style="font-size:0.9rem">Kelola dan tambah keahlian agar lowongan yang cocok makin banyak</div>
            <div class="bt-tile__note" style="color:#3D91C7">Buka &rarr;</div>
        </a>
        <a href="{{ route('pencari.cari-pekerjaan') }}" class="bt-tile bt-tile--accent bt-tile--plain">
            <div class="bt-tile__label">Cari pekerjaan</div>
            <div class="bt-tile__note" style="font-size:0.9rem">Telusuri lowongan berdasarkan jenis dan lokasi</div>
            <div class="bt-tile__note" style="color:#3D91C7">Telusuri &rarr;</div>
        </a>
    </div>

    {{-- Lamaran terakhir --}}
    <div class="bt-card bt-s12">
        <div class="bt-head">
            <h2 class="bt-title">Lamaran terakhir</h2>
            <a href="{{ route('pencari.lamaran-saya') }}" class="bt-link">Semua</a>
        </div>
        <div class="bt-list">
            @forelse($lamaranTerakhir as $lamaran)
                @php
                    $statusClass = match ($lamaran->status_lamaran) {
                        'menunggu' => 'bt-pill--warn',
                        'diterima' => '',
                        'ditolak'  => 'bt-pill--mute',
                        'selesai'  => 'bt-pill--dark',
                        default    => 'bt-pill--mute',
                    };
                    $statusLabel = match ($lamaran->status_lamaran) {
                        'menunggu' => 'Menunggu',
                        'diterima' => 'Diterima',
                        'ditolak'  => 'Ditolak',
                        'selesai'  => 'Selesai',
                        default    => ucfirst(str_replace('_', ' ', $lamaran->status_lamaran)),
                    };
                @endphp
                <a href="{{ route('pekerjaan.show', $lamaran->pekerjaan->id_pekerjaan) }}" class="bt-row">
                    <div class="bt-row__icon">{{ substr($lamaran->pekerjaan->nama_pekerjaan ?? 'P', 0, 1) }}</div>
                    <div>
                        <div class="bt-row__title">{{ $lamaran->pekerjaan->nama_pekerjaan ?? 'Pekerjaan' }}</div>
                        <div class="bt-row__desc">{{ \Carbon\Carbon::parse($lamaran->tanggal_submit)->locale('id')->diffForHumans() }}</div>
                    </div>
                    <span class="bt-pill {{ $statusClass }}">{{ $statusLabel }}</span>
                </a>
            @empty
                <div class="bt-empty">Belum ada lamaran.</div>
            @endforelse
        </div>
    </div>

</div>
@endsection
