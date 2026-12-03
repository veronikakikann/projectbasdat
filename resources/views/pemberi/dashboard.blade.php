@extends('pemberi.layout')

@section('title', 'Beranda')

@section('content')
@php
    $totalLowongan = collect($perStatus)->sum();
    $selesai = $perStatus['selesai'] ?? 0;
    $persenSelesai = $totalLowongan > 0 ? round($selesai / $totalLowongan * 100) : 0;

    $daftarStatus = [
        'tersedia'          => 'Tersedia',
        'penuh'             => 'Penuh',
        'sedang_dikerjakan' => 'Sedang dikerjakan',
        'selesai'           => 'Selesai',
    ];
@endphp

<div class="bt-grid">

    {{-- Kartu foto --}}
    <div class="bt-hero bt-s7">
        <img src="{{ asset('img/landing/hero-3.jpg') }}" alt="Pekerja sedang bekerja">
        <div class="bt-hero__body">
            <span class="bt-chip">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            <h1>Hai, {{ session('user_name', 'Pemberi Kerja') }}!</h1>
            <p>
                @if($pelamarMenunggu > 0)
                    Ada <strong>{{ $pelamarMenunggu }} pelamar baru</strong> yang menunggu untuk ditinjau hari ini. Mari mulai proses seleksinya.
                @else
                    Belum ada pelamar baru yang menunggu tinjauan. Buat lowongan baru untuk menarik lebih banyak pekerja.
                @endif
            </p>
            <a href="{{ route('pemberi.pekerjaan.create') }}" class="bt-btn">+ Buat Lowongan Baru</a>
        </div>
    </div>

    {{-- Kartu angka --}}
    <div class="bt-s5 bt-tiles">
        <div class="bt-tile bt-tile--navy">
            <div class="bt-tile__label">Lowongan aktif</div>
            <div class="bt-tile__num">{{ $perStatus['tersedia'] ?? 0 }}</div>
            <a href="{{ route('pemberi.pekerjaan.index') }}" class="bt-tile__note" style="color:#9ED5F4;text-decoration:none">Lihat lowongan &rarr;</a>
        </div>
        <a href="{{ route('pemberi.lamaran.index') }}" class="bt-tile bt-tile--sky">
            <div class="bt-tile__label">Menunggu tinjauan</div>
            <div class="bt-tile__num">{{ $pelamarMenunggu }}</div>
            <div class="bt-tile__note">Tinjau sekarang &rarr;</div>
        </a>
        <div class="bt-tile bt-ring">
            <div class="bt-ring__dial" role="img" aria-label="{{ $persenSelesai }} persen lowongan selesai"
                 style="background: conic-gradient(#12324A 0 {{ $persenSelesai }}%, #E3EDF4 {{ $persenSelesai }}% 100%)">
                <span>{{ $persenSelesai }}%</span>
            </div>
            <div class="bt-ring__text"><b>{{ $selesai }}</b>pekerjaan selesai</div>
        </div>
        <div class="bt-tile bt-tile--accent">
            <div class="bt-tile__label">Total pelamar</div>
            <div class="bt-tile__num">{{ $totalPelamar }}</div>
            <div class="bt-tile__note" style="color:#5B6472">dari semua lowongan</div>
        </div>
    </div>

    {{-- Lowongan terbaru --}}
    <div class="bt-card bt-s7">
        <div class="bt-head">
            <h2 class="bt-title">Lowongan terbaru</h2>
            <a href="{{ route('pemberi.pekerjaan.index') }}" class="bt-link">Lihat semua</a>
        </div>
        <div class="bt-list">
            @forelse($terbaru as $job)
                <a href="{{ route('pemberi.pekerjaan.show', $job->id_pekerjaan) }}" class="bt-row">
                    <div class="bt-row__icon">{{ substr($job->nama_pekerjaan, 0, 1) }}</div>
                    <div>
                        <div class="bt-row__title">{{ $job->nama_pekerjaan }}</div>
                        <div class="bt-row__desc">{{ $job->lamaran_count }} pelamar</div>
                    </div>
                    @if($job->menunggu_count > 0)
                        <span class="bt-pill bt-pill--warn">{{ $job->menunggu_count }} menunggu</span>
                    @else
                        <span class="bt-pill">Tidak ada yang menunggu</span>
                    @endif
                </a>
            @empty
                <div class="bt-empty">Belum ada lowongan.</div>
            @endforelse
        </div>
    </div>

    {{-- Status lowongan --}}
    <div class="bt-card bt-s5">
        <div class="bt-head">
            <div>
                <h2 class="bt-title">Status lowongan</h2>
                <div class="bt-sub">{{ $totalLowongan }} lowongan secara keseluruhan</div>
            </div>
        </div>
        <div class="bt-bars">
            @foreach($daftarStatus as $kunci => $label)
                @php
                    $jumlah = $perStatus[$kunci] ?? 0;
                    $lebar = $totalLowongan > 0 ? round($jumlah / $totalLowongan * 100) : 0;
                @endphp
                <div>
                    <div class="bt-bar__top"><span>{{ $label }}</span><span>{{ $jumlah }}</span></div>
                    <div class="bt-bar__track"><div class="bt-bar__fill" style="width: {{ $lebar }}%"></div></div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
