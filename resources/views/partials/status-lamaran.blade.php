@php
    $statusLamaran = $lamaran->status_lamaran === 'diterima' && $lamaran->pekerjaan->status_pekerjaan === 'sedang_dikerjakan'
        ? 'sedang_dikerjakan'
        : $lamaran->status_lamaran;
    $labelLamaran = match ($statusLamaran) {
        'menunggu' => 'Diajukan',
        'sedang_dikerjakan' => 'Berjalan',
        default => ucfirst($statusLamaran),
    };
@endphp

<span class="{{ $kelasBadge ?? 'status-badge' }} bursa-status" data-status="{{ $statusLamaran }}">{{ $labelLamaran }}</span>
