@extends('layout')

@section('title', 'Teman Kerja | Tentang Kami')

@section('styles')
<style>
    .page-head { padding: clamp(3rem, 8vw, 5.5rem) 0 clamp(2.5rem, 6vw, 4rem); border-bottom: 1px solid var(--color-border); }
    .page-head h1 {
        font-family: var(--font-heading); font-weight: 800; letter-spacing: -0.02em;
        font-size: clamp(2.2rem, 5vw, 3.4rem); line-height: 1.1; color: var(--color-navy);
        max-width: 18ch; margin-bottom: 1.3rem;
    }
    .page-head p { color: var(--color-ink-soft); font-size: 1.1rem; max-width: 66ch; }

    /* Nilai */
    .values { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; margin-top: 2.4rem; }
    .value { border-top: 3px solid var(--color-primary-dark); padding-top: 1.1rem; }
    .value h3 { font-family: var(--font-heading); font-size: 1.1rem; font-weight: 800; color: var(--color-navy); margin-bottom: 0.4rem; }
    .value p { color: var(--color-ink-soft); font-size: 0.95rem; }
    @media (max-width: 780px) { .values { grid-template-columns: 1fr; gap: 1.6rem; } }

    /* Peran */
    .role { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(2rem, 6vw, 5rem); align-items: center; }
    .role + .role { margin-top: clamp(3rem, 7vw, 5rem); }
    .role--rev .role__photo { order: 2; }
    .role__photo img { width: 100%; aspect-ratio: 3 / 2; object-fit: cover; border-radius: 6px; }
    .role h2 { font-family: var(--font-heading); font-weight: 800; font-size: clamp(1.6rem, 3vw, 2.1rem); color: var(--color-navy); margin-bottom: 0.8rem; }
    .role__desc { color: var(--color-ink-soft); margin-bottom: 1.4rem; }
    .steps { list-style: none; counter-reset: s; display: grid; gap: 0.75rem; }
    .steps li { counter-increment: s; display: grid; grid-template-columns: 2rem 1fr; gap: 0.7rem; font-size: 0.95rem; color: var(--color-ink-soft); }
    .steps li::before {
        content: counter(s); width: 1.7rem; height: 1.7rem; border-radius: 50%;
        background: var(--color-navy); color: #fff; font-size: 0.8rem; font-weight: 700;
        display: inline-flex; align-items: center; justify-content: center; margin-top: 0.1rem;
    }
    .steps strong { color: var(--color-ink); }
    @media (max-width: 860px) { .role { grid-template-columns: 1fr; } .role--rev .role__photo { order: 0; } }

    /* Verifikasi */
    .verify { background: var(--color-navy); color: #fff; }
    .verify__inner { max-width: 760px; }
    .verify h2 { font-family: var(--font-heading); font-weight: 800; font-size: clamp(1.6rem, 3vw, 2.1rem); margin-bottom: 0.9rem; }
    .verify p { color: rgba(255, 255, 255, 0.84); }
</style>
@endsection

@section('content')
<section class="page-head">
    <div class="container">
        <p class="eyebrow">Tentang Kami</p>
        <h1>Mempertemukan kebutuhan kerja dengan tenaga yang tepat.</h1>
        <p>Teman Kerja hadir untuk mempertemukan orang yang membutuhkan pekerjaan dengan orang yang membutuhkan bantuan. Kami menyediakan ruang bagi pencari kerja dan pemberi kerja untuk saling menemukan berdasarkan kebutuhan, keahlian, dan lokasi.</p>
    </div>
</section>

<section class="section" style="padding-bottom: 0">
    <div class="container">
        <p class="eyebrow">Prinsip layanan</p>
        <h2 class="section__title">Tiga hal yang kami jaga.</h2>
        <div class="values">
            <div class="value">
                <h3>Akun terverifikasi</h3>
                <p>Setiap pengguna terdaftar dan melalui verifikasi sebelum memakai layanan.</p>
            </div>
            <div class="value">
                <h3>Upah yang jelas</h3>
                <p>Upah dicantumkan pada setiap lowongan sebagai nominal per orang.</p>
            </div>
            <div class="value">
                <h3>Penilaian dua arah</h3>
                <p>Setelah pekerjaan selesai, pekerja dan pemberi kerja saling memberi penilaian.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">

        <div class="role">
            <div class="role__photo">
                <img src="{{ asset('img/landing/tentang-pencari.jpg') }}" alt="Pekerja taman sedang memangkas rumput" loading="lazy">
            </div>
            <div>
                <p class="eyebrow">Untuk pencari kerja</p>
                <h2>Pencari Kerja</h2>
                <p class="role__desc">Punya keahlian dan sedang mencari pekerjaan? Teman Kerja membantu Anda menemukan pekerjaan harian dan lepas yang sesuai dengan kemampuan dan lokasi Anda.</p>
                <ol class="steps">
                    <li><div><strong>Buat akun.</strong> Daftarkan diri dan lengkapi informasi yang diperlukan.</div></li>
                    <li><div><strong>Verifikasi.</strong> Pastikan akun terdaftar dan membantu menjaga keamanan.</div></li>
                    <li><div><strong>Temukan pekerjaan.</strong> Cari berdasarkan jenis, lokasi, dan waktu.</div></li>
                    <li><div><strong>Ajukan diri.</strong> Ajukan diri kepada pemberi kerja pada pekerjaan yang sesuai.</div></li>
                    <li><div><strong>Mulai bekerja.</strong> Setelah disepakati kedua pihak, Anda dapat mulai bekerja.</div></li>
                </ol>
            </div>
        </div>

        <div class="role role--rev">
            <div class="role__photo">
                <img src="{{ asset('img/landing/tentang-pemberi.jpg') }}" alt="Petugas kebersihan sedang bekerja" loading="lazy">
            </div>
            <div>
                <p class="eyebrow">Untuk pemberi kerja</p>
                <h2>Pemberi Kerja</h2>
                <p class="role__desc">Butuh bantuan untuk pekerjaan harian? Teman Kerja membantu Anda menemukan pekerja yang sesuai dengan kebutuhan, baik untuk pekerjaan sederhana maupun yang memerlukan keahlian tertentu.</p>
                <ol class="steps">
                    <li><div><strong>Buat akun.</strong> Daftarkan diri sebagai pemberi kerja dan lengkapi informasi.</div></li>
                    <li><div><strong>Verifikasi.</strong> Verifikasi akun untuk menciptakan lingkungan kerja yang tepercaya.</div></li>
                    <li><div><strong>Buat lowongan.</strong> Jelaskan pekerjaan, lokasi, upah, dan persyaratan.</div></li>
                    <li><div><strong>Temukan pekerja.</strong> Lihat pencari kerja yang tertarik dan sesuai kebutuhan.</div></li>
                    <li><div><strong>Tentukan pekerja.</strong> Hubungi dan sepakati detail pekerjaan dengan pekerja yang dipilih.</div></li>
                </ol>
            </div>
        </div>

    </div>
</section>

<section class="section verify">
    <div class="container">
        <div class="verify__inner">
            <p class="eyebrow" style="color: var(--color-primary)">Keamanan</p>
            <h2>Mengapa harus terverifikasi?</h2>
            <p>Keamanan dan kepercayaan menjadi bagian penting dalam Teman Kerja. Karena itu, setiap pengguna perlu memiliki akun dan melalui proses verifikasi sebelum menggunakan layanan. Verifikasi membantu memastikan bahwa pengguna yang berinteraksi di platform merupakan pengguna yang terdaftar.</p>
        </div>
    </div>
</section>
@endsection
