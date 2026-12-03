@extends('layout')

@section('title', 'Teman Kerja | Kontak Kami')

@section('styles')
<style>
    .page-head { padding: clamp(3rem, 8vw, 5.5rem) 0 clamp(2.5rem, 6vw, 4rem); border-bottom: 1px solid var(--color-border); }
    .page-head h1 {
        font-family: var(--font-heading); font-weight: 800; letter-spacing: -0.02em;
        font-size: clamp(2.2rem, 5vw, 3.4rem); line-height: 1.1; color: var(--color-navy);
        max-width: 18ch; margin-bottom: 1.3rem;
    }
    .page-head p { color: var(--color-ink-soft); font-size: 1.1rem; max-width: 66ch; }

    .contact { display: grid; grid-template-columns: 1fr 1.5fr; gap: clamp(2rem, 6vw, 5rem); align-items: start; }
    .contact__note { color: var(--color-ink-soft); }

    .contact__list { list-style: none; border-top: 1px solid var(--color-border); }
    .contact__item {
        display: grid; grid-template-columns: 3rem 1fr auto; gap: 1rem; align-items: center;
        padding: 1.5rem 0; border-bottom: 1px solid var(--color-border);
        transition: background 0.15s ease;
    }
    a.contact__item:hover { background: var(--color-tint); }
    .contact__icon {
        width: 3rem; height: 3rem; border-radius: 50%; background: var(--color-tint);
        display: flex; align-items: center; justify-content: center; color: var(--color-navy);
    }
    .contact__label { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--color-ink-soft); }
    .contact__value { font-family: var(--font-heading); font-weight: 800; font-size: 1.15rem; color: var(--color-navy); overflow-wrap: anywhere; }
    .contact__desc { font-size: 0.9rem; color: var(--color-ink-soft); }
    .contact__go { color: var(--color-primary-dark); font-weight: 600; font-size: 0.9rem; white-space: nowrap; }

    @media (max-width: 860px) {
        .contact { grid-template-columns: 1fr; }
        .contact__item { grid-template-columns: 3rem 1fr; }
        .contact__go { display: none; }
    }
</style>
@endsection

@section('content')
<section class="page-head">
    <div class="container">
        @php
            $dashboard = session('login') ? match (session('role')) {
                'pemberi_kerja' => 'pemberi.dashboard',
                'pencari_kerja' => 'pencari.dashboard',
                'admin' => 'admin.dashboard',
                default => null,
            } : null;
        @endphp
        @if($dashboard)
            <p style="margin-bottom: 1rem;"><a href="{{ route($dashboard) }}">← Kembali ke akun</a></p>
        @endif
        <p class="eyebrow">Kontak Kami</p>
        <h1>Butuh bantuan? Kami siap membantu.</h1>
        <p>Punya pertanyaan, menemukan kendala, atau ingin menyampaikan masukan? Hubungi Teman Kerja melalui salah satu kanal berikut.</p>
    </div>
</section>

<section class="section">
    <div class="container contact">
        <div>
            <p class="eyebrow">Hubungi kami</p>
            <h2 class="section__title">Pilih kanal yang paling nyaman.</h2>
            <p class="contact__note">Sertakan nama dan jenis akun (pencari kerja atau pemberi kerja) saat menghubungi agar kami dapat membantu lebih cepat.</p>
        </div>

        <div class="contact__list">
            <a href="mailto:temankerja@gmail.com" class="contact__item">
                <span class="contact__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </span>
                <div>
                    <div class="contact__label">Email</div>
                    <div class="contact__value">temankerja@gmail.com</div>
                    <div class="contact__desc">Untuk pertanyaan, bantuan akun, atau laporan masalah.</div>
                </div>
                <span class="contact__go">Kirim email &rarr;</span>
            </a>

            <a href="https://wa.me/6281234567890" target="_blank" rel="noopener" class="contact__item">
                <span class="contact__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                </span>
                <div>
                    <div class="contact__label">WhatsApp</div>
                    <div class="contact__value">08xx-xxxx-xxxx</div>
                    <div class="contact__desc">Untuk bantuan dan pertanyaan secara langsung dengan tim kami.</div>
                </div>
                <span class="contact__go">Buka WhatsApp &rarr;</span>
            </a>

            <a href="https://maps.google.com/?q=Fakultas+Teknologi+Maju+dan+Multidisiplin+Universitas+Airlangga+Surabaya" target="_blank" rel="noopener" class="contact__item">
                <span class="contact__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                    <div class="contact__label">Alamat</div>
                    <div class="contact__value">FTMM Universitas Airlangga, Surabaya</div>
                    <div class="contact__desc">Fakultas Teknologi Maju dan Multidisiplin, Universitas Airlangga.</div>
                </div>
                <span class="contact__go">Lihat peta &rarr;</span>
            </a>
        </div>
    </div>
</section>
@endsection
