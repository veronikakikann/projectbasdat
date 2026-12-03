@php
    $statusLowongan = $pekerjaan->status_pekerjaan === 'tersedia' && ($jumlahPelamar ?? 0) > 0
        ? 'ada_pelamar'
        : $pekerjaan->status_pekerjaan;
    $labelLowongan = $statusLowongan === 'ada_pelamar' ? 'Ada Pelamar' : $pekerjaan->label_status;
@endphp

<span class="{{ $kelasBadge ?? 'status-badge' }} bursa-status" data-status="{{ $statusLowongan }}">{{ $labelLowongan }}</span>
