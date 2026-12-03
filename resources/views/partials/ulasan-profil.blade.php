<section class="profile-reviews" aria-label="Rating dan ulasan">
    <h3 class="profile-reviews__heading">Reputasi Anda</h3>
    @if($stat->jumlah)
        <p class="profile-reviews__summary">
            <strong>★ {{ number_format($stat->rata, 1, ',', '.') }} / 5</strong>
            <span>{{ $stat->jumlah }} penilaian</span>
        </p>
        <h4 class="profile-reviews__heading">Ulasan Terbaru</h4>
        <ul class="profile-reviews__list">
            @foreach($ulasan as $ulasanItem)
                @php
                    $komentar = trim($ulasanItem->kategori_komentar ?? '');
                    $penilai = $ulasanItem->arah_rating === 'pekerja_ke_pemberi'
                        ? ($ulasanItem->lamaran?->pencariKerja?->nama ?? 'Pencari kerja')
                        : ($ulasanItem->lamaran?->pekerjaan?->pemberiKerja?->nama ?? 'Pemberi kerja');
                @endphp
                <li>
                    <div class="profile-reviews__byline">
                        <strong>{{ $penilai }}</strong>
                        <span>★ {{ $ulasanItem->skor }} / 5</span>
                    </div>
                    <p class="profile-reviews__comment">{{ $komentar !== '' ? $komentar : 'Tanpa komentar' }}</p>
                    <time datetime="{{ $ulasanItem->tanggal_rating->toIso8601String() }}">{{ $ulasanItem->tanggal_rating->locale('id')->diffForHumans() }}</time>
                </li>
            @endforeach
        </ul>
    @else
        <p>Belum ada ulasan.</p>
    @endif
</section>
