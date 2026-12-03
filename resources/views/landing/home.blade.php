@extends('layout')

@section('title', 'Teman Kerja | Beranda')

@section('styles')
<style>
    /* ===== Hero: foto pekerja berganti otomatis ===== */
    .hero { position: relative; height: clamp(460px, 78vh, 720px); background: var(--color-navy); overflow: hidden; }
    .hero__slide {
        position: absolute; inset: 0; opacity: 0;
        transition: opacity 0.7s ease;
    }
    .hero__slide.is-on { opacity: 1; }
    @media (prefers-reduced-motion: reduce) { .hero__slide { transition: none; } }
    .hero__slide img { width: 100%; height: 100%; object-fit: cover; }
    .hero::after {
        content: ''; position: absolute; inset: 0; pointer-events: none;
        background: linear-gradient(90deg, rgba(10, 32, 50, 0.86) 0%, rgba(10, 32, 50, 0.55) 48%, rgba(10, 32, 50, 0.12) 100%);
    }
    .hero__inner { position: absolute; inset: 0; z-index: 2; display: flex; align-items: center; }
    .hero__content { max-width: 640px; color: #fff; }
    .hero__content .eyebrow { color: var(--color-primary); }
    .hero__content h1 {
        font-family: var(--font-heading); font-weight: 800;
        font-size: clamp(2.1rem, 5vw, 3.6rem); line-height: 1.1; letter-spacing: -0.02em;
        margin-bottom: 1.2rem;
    }
    .hero__content p { font-size: 1.05rem; color: rgba(255, 255, 255, 0.88); max-width: 54ch; margin-bottom: 2rem; }
    .hero__cta { display: flex; flex-wrap: wrap; gap: 0.8rem; }

    .hero__dots { position: absolute; z-index: 3; left: 0; right: 0; bottom: 1.4rem; }
    .hero__dots .container { display: flex; gap: 0.5rem; }
    .hero__dot {
        width: 34px; height: 4px; border: 0; border-radius: 2px; cursor: pointer;
        background: rgba(255, 255, 255, 0.4); transition: background 0.2s ease;
    }
    .hero__dot.is-on { background: #fff; }

    /* ===== Baris poin di bawah hero ===== */
    .points { border-bottom: 1px solid var(--color-border); }
    .points__grid { display: grid; grid-template-columns: repeat(4, 1fr); }
    .points__item { padding: 1.3rem 1.2rem 1.3rem 0; font-size: 0.88rem; color: var(--color-ink-soft); }
    .points__item strong { display: block; font-family: var(--font-heading); font-size: 0.78rem; letter-spacing: 0.1em; text-transform: uppercase; color: var(--color-navy); margin-bottom: 0.15rem; }
    @media (max-width: 780px) { .points__grid { grid-template-columns: 1fr 1fr; } }

    /* ===== Peta keterhubungan ===== */
    .connect { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(2rem, 6vw, 5rem); align-items: center; }
    .connect__list { list-style: none; margin-top: 1.6rem; display: grid; gap: 1rem; }
    .connect__list li { padding-left: 1.4rem; position: relative; color: var(--color-ink-soft); }
    .connect__list li::before { content: ''; position: absolute; left: 0; top: 0.65em; width: 8px; height: 8px; border-radius: 50%; background: var(--color-primary-dark); }
    .connect__list strong { color: var(--color-navy); }
    .connect__art { display: flex; flex-direction: column; align-items: center; gap: 0.8rem; }

    .map { max-width: 500px; overflow: visible; }
    .map__link {
        fill: none; stroke: var(--color-primary-dark); stroke-width: 3.5;
        stroke-linecap: round; stroke-dasharray: 0.1 11;
        animation: link-flow 1.4s linear infinite;
    }
    .map__dot { fill: var(--color-navy); stroke: #fff; stroke-width: 2; }
    .map__halo { fill: rgba(61, 145, 199, 0.16); }
    .map__pulse {
        fill: none; stroke: var(--color-primary-dark); stroke-width: 2;
        transform-box: fill-box; transform-origin: center;
        animation: pin-pulse 2.4s ease-out infinite;
    }
    .map__match rect { fill: var(--color-navy); }
    .map__match text { fill: #fff; font-family: var(--font-heading); font-weight: 800; font-size: 14px; }
    .map__match { animation: match-pop 3.2s ease-in-out infinite; transform-box: fill-box; transform-origin: center; }

    .map-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.5rem 1.4rem; list-style: none; font-size: 0.85rem; font-weight: 600; color: var(--color-ink-soft); }
    .map-legend li { display: flex; align-items: center; gap: 0.45rem; }
    .map-legend__pin { width: 12px; height: 12px; border-radius: 50%; }
    .map-legend__pin--pemberi { background: var(--color-navy); }
    .map-legend__pin--pencari { background: var(--color-secondary); }
    .map-legend__line { width: 24px; border-top: 3px dotted var(--color-primary-dark); }

    @keyframes link-flow { to { stroke-dashoffset: -11.1; } }
    @keyframes pin-pulse { 0% { transform: scale(0.8); opacity: 0.9; } 100% { transform: scale(1.9); opacity: 0; } }
    @keyframes match-pop { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
    @media (prefers-reduced-motion: reduce) { .map__link, .map__pulse, .map__match { animation: none; } .map__dot { display: none; } }
    @media (max-width: 860px) { .connect { grid-template-columns: 1fr; } }

    /* ===== Penilaian pengguna ===== */
    .rate__cards { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.3rem; margin-top: 2.6rem; }
    .rate__card { background: #fff; border: 1px solid var(--color-border); border-radius: 14px; padding: 2rem; }
    .rate__card--dark { background: var(--color-navy); border-color: var(--color-navy); color: #fff; }
    .rate__label { font-size: 0.78rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: var(--color-ink-soft); }
    .rate__card--dark .rate__label, .rate__card--dark .rate__meta { color: #9FB8CB; }
    .rate__score { display: flex; align-items: baseline; flex-wrap: wrap; gap: 0.9rem; margin: 0.7rem 0 0.3rem; }
    .rate__num { font-family: var(--font-heading); font-weight: 800; font-size: 3.8rem; line-height: 1; color: var(--color-navy); }
    .rate__card--dark .rate__num { color: #fff; }
    .rate__stars { color: var(--color-secondary); font-size: 1.5rem; letter-spacing: 3px; }
    .rate__stars--off { color: #D3DDE6; }
    .rate__card--dark .rate__stars--off { color: rgba(255, 255, 255, 0.25); }
    .rate__meta { font-size: 0.85rem; color: var(--color-ink-soft); margin-bottom: 1.4rem; }
    .rate__bars { display: grid; gap: 0.55rem; }
    .rate__bar { display: grid; grid-template-columns: 1.1rem 1fr 2.4rem; gap: 0.65rem; align-items: center; font-size: 0.8rem; color: var(--color-ink-soft); }
    .rate__card--dark .rate__bar { color: #C9D8E4; }
    .rate__pct { text-align: right; }
    .rate__track { height: 8px; border-radius: 99px; background: #E3EDF4; }
    .rate__card--dark .rate__track { background: var(--color-navy-soft); }
    .rate__fill { height: 100%; border-radius: 99px; background: var(--color-navy); }
    .rate__card--dark .rate__fill { background: var(--color-primary); }
    .rate__stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.3rem; margin-top: 1.4rem; }
    .rate__stats div { border-top: 3px solid var(--color-primary-dark); padding-top: 1rem; font-size: 0.9rem; color: var(--color-ink-soft); }
    .rate__stats strong { display: block; font-family: var(--font-heading); font-weight: 800; font-size: 2.1rem; line-height: 1; color: var(--color-navy); margin-bottom: 0.4rem; }
    .rate__tagtitle { font-weight: 600; font-size: 0.9rem; color: var(--color-navy); margin: 2.2rem 0 0.7rem; }
    .rate__tags { display: flex; flex-wrap: wrap; gap: 0.6rem; }
    .rate__tags span { background: #fff; border: 1px solid #D3E3EF; color: var(--color-navy-soft); font-size: 0.88rem; font-weight: 600; padding: 0.5rem 1.1rem; border-radius: 999px; }
    @media (max-width: 860px) { .rate__cards, .rate__stats { grid-template-columns: 1fr; } .rate__num { font-size: 3rem; } }

    /* ===== Kartu keahlian ===== */
    .skills__head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 1rem 2rem; margin-bottom: 2.2rem; }
    .skills__grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.1rem; }
    .skill { position: relative; display: block; aspect-ratio: 3 / 4; overflow: hidden; border-radius: 6px; background: var(--color-navy); }
    .skill img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
    .skill:hover img { transform: scale(1.04); }
    .skill::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(10, 32, 50, 0) 45%, rgba(10, 32, 50, 0.85) 100%); }
    .skill__text { position: absolute; z-index: 2; left: 1.1rem; right: 1.1rem; bottom: 1.1rem; color: #fff; }
    .skill__text h3 { font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800; }
    .skill__text p { font-size: 0.82rem; color: rgba(255, 255, 255, 0.82); }
    @media (max-width: 960px) { .skills__grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 480px) { .skill { aspect-ratio: 4 / 3; } .skills__grid { grid-template-columns: 1fr; } }

    /* ===== Ajakan bergabung ===== */
    .cta { background: var(--color-navy); color: #fff; text-align: center; }
    .cta h2 { font-family: var(--font-heading); font-weight: 800; font-size: clamp(1.6rem, 3.2vw, 2.2rem); margin-bottom: 0.8rem; }
    .cta p { color: rgba(255, 255, 255, 0.82); max-width: 58ch; margin: 0 auto 1.8rem; }
    .cta__btns { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.8rem; }
</style>
@endsection

@section('content')
{{-- ============ HERO ============ --}}
<section class="hero" id="hero" aria-label="Pekerja di lapangan">
    <div class="hero__slide is-on"><img src="{{ asset('img/landing/hero-1.jpg') }}" alt="Pekerja mengangkut batu bata" style="object-position: 50% 45%"></div>
    <div class="hero__slide"><img src="{{ asset('img/landing/hero-2.jpg') }}" alt="Pekerja memasang kusen dengan bor" style="object-position: 60% 50%"></div>
    <div class="hero__slide"><img src="{{ asset('img/landing/hero-3.jpg') }}" alt="Pekerja memperbaiki bagian atap rumah" style="object-position: 50% 55%"></div>
    <div class="hero__slide"><img src="{{ asset('img/landing/hero-4.jpg') }}" alt="Pekerja membersihkan tangga dengan blower" style="object-position: 70% 30%"></div>

    <div class="hero__inner">
        <div class="container">
            <div class="hero__content">
                <p class="eyebrow">Bursa kerja harian dan lepas</p>
                <h1>Pekerjaan harian, dipertemukan dengan tepercaya.</h1>
                <p>Teman Kerja mempertemukan pencari kerja dan pemberi kerja di sekitar Anda berdasarkan keahlian dan lokasi, melalui akun yang telah diverifikasi.</p>
                <div class="hero__cta">
                    <a href="/login" class="btn-light">Masuk ke Akun</a>
                    <a href="/register" class="btn-line">Daftar</a>
                </div>
            </div>
        </div>
    </div>

    <div class="hero__dots"><div class="container" id="heroDots"></div></div>
</section>

<section class="points">
    <div class="container points__grid">
        <div class="points__item"><strong>Akun terverifikasi</strong>Setiap pengguna melalui verifikasi.</div>
        <div class="points__item"><strong>Sesuai lokasi</strong>Lowongan di wilayah Anda.</div>
        <div class="points__item"><strong>Upah jelas</strong>Nominal dicantumkan per orang.</div>
        <div class="points__item"><strong>Penilaian dua arah</strong>Pekerja dan pemberi kerja saling menilai.</div>
    </div>
</section>

{{-- ============ PETA KETERHUBUNGAN ============ --}}
<section class="section section--tint">
    <div class="container connect">
        <div>
            <p class="eyebrow">Cara kami bekerja</p>
            <h2 class="section__title">Dipertemukan berdasarkan lokasi dan keahlian.</h2>
            <p class="section__lead">Pemberi kerja membuka lowongan, pencari kerja dengan keahlian yang sesuai di sekitarnya mengajukan diri. Keduanya disepakati langsung di dalam sistem.</p>
            <ul class="connect__list">
                <li><strong>Pemberi kerja</strong> menuliskan pekerjaan, lokasi, jumlah pekerja, dan upah per orang.</li>
                <li><strong>Pencari kerja</strong> menemukan lowongan yang cocok dengan keahlian dan jaraknya.</li>
                <li><strong>Kedua pihak</strong> berkomunikasi, bekerja, lalu saling memberi penilaian.</li>
            </ul>
        </div>

        <div class="connect__art">
            <svg class="map" viewBox="0 0 480 480" width="100%" role="img" aria-label="Pemberi kerja dan pencari kerja saling terhubung">
                <defs>
                    <g id="pin">
                        <path d="M0 0 C-8 -8 -13 -17 -13 -26 C-13 -35.9 -7.2 -43 0 -43 C7.2 -43 13 -35.9 13 -26 C13 -17 8 -8 0 0 Z" stroke="#fff" stroke-width="1.6"/>
                        <circle cx="0" cy="-26" r="5" fill="#fff"/>
                    </g>
                </defs>
                <path class="map__link" d="M 135 205 Q 116 139 62 97"/>
                <path class="map__link" d="M 135 205 Q 206 154 235 72"/>
                <path class="map__link" d="M 135 205 Q 85 275 85 362"/>
                <path class="map__link" d="M 355 155 Q 308 94 235 72"/>
                <path class="map__link" d="M 355 155 Q 399 137 425 97"/>
                <path class="map__link" d="M 355 155 Q 371 233 430 287"/>
                <path class="map__link" d="M 270 365 Q 178 334 85 362"/>
                <path class="map__link" d="M 270 365 Q 363 351 430 287"/>

                <circle class="map__dot" r="4.5"><animateMotion dur="3.6s" repeatCount="indefinite" path="M 135 205 Q 116 139 62 97"/></circle>
                <circle class="map__dot" r="4.5"><animateMotion dur="4.2s" repeatCount="indefinite" path="M 355 155 Q 308 94 235 72"/></circle>
                <circle class="map__dot" r="4.5"><animateMotion dur="3.9s" repeatCount="indefinite" path="M 270 365 Q 178 334 85 362"/></circle>
                <circle class="map__dot" r="4.5"><animateMotion dur="4.6s" repeatCount="indefinite" path="M 355 155 Q 371 233 430 287"/></circle>

                <use href="#pin" transform="translate(62,120) scale(0.9)" fill="var(--color-secondary)"/>
                <use href="#pin" transform="translate(235,95) scale(0.9)" fill="var(--color-secondary)"/>
                <use href="#pin" transform="translate(430,310) scale(0.9)" fill="var(--color-secondary)"/>
                <use href="#pin" transform="translate(85,385) scale(0.9)" fill="var(--color-secondary)"/>
                <use href="#pin" transform="translate(425,120) scale(0.9)" fill="var(--color-secondary)"/>

                <circle class="map__pulse" cx="135" cy="205" r="26"/>
                <circle class="map__halo" cx="135" cy="205" r="26"/>
                <use href="#pin" transform="translate(135,235) scale(1.15)" fill="var(--color-navy)"/>
                <circle class="map__pulse" cx="355" cy="155" r="26"/>
                <circle class="map__halo" cx="355" cy="155" r="26"/>
                <use href="#pin" transform="translate(355,185) scale(1.15)" fill="var(--color-navy)"/>
                <circle class="map__pulse" cx="270" cy="365" r="26"/>
                <circle class="map__halo" cx="270" cy="365" r="26"/>
                <use href="#pin" transform="translate(270,395) scale(1.15)" fill="var(--color-navy)"/>

                <g transform="translate(196,146)"><g class="map__match"><rect x="-32" y="-13" width="64" height="26" rx="13"/><text y="5" text-anchor="middle">Cocok!</text></g></g>
            </svg>
            <ul class="map-legend">
                <li><i class="map-legend__pin map-legend__pin--pemberi"></i>Pemberi Kerja</li>
                <li><i class="map-legend__pin map-legend__pin--pencari"></i>Pencari Kerja</li>
                <li><i class="map-legend__line"></i>Terhubung</li>
            </ul>
        </div>
    </div>
</section>

{{-- ============ PENILAIAN PENGGUNA ============ --}}
@if($penilaian)
@php
    $kartu = [
        ['judul' => 'Rata-rata penilaian pencari kerja', 'ket' => 'oleh pemberi kerja', 'data' => $penilaian['pencari'], 'gelap' => false],
        ['judul' => 'Rata-rata penilaian pemberi kerja', 'ket' => 'oleh pencari kerja', 'data' => $penilaian['pemberi'], 'gelap' => true],
    ];
@endphp
<section class="section">
    <div class="container">
        <p class="eyebrow">Penilaian pengguna</p>
        <h2 class="section__title" style="max-width: 20ch">Dinilai langsung oleh yang bekerja bersama.</h2>
        <p class="section__lead">Setelah setiap pekerjaan selesai, pekerja dan pemberi kerja saling memberi penilaian. Angka di bawah dihitung dari penilaian yang masuk ke Teman Kerja.</p>

        <div class="rate__cards">
            @foreach($kartu as $k)
                @php
                    $rata = $k['data']['rata'];
                    $penuh = (int) round($rata);
                @endphp
                <div class="rate__card {{ $k['gelap'] ? 'rate__card--dark' : '' }}">
                    <div class="rate__label">{{ $k['judul'] }}</div>
                    <div class="rate__score">
                        <span class="rate__num">{{ number_format($rata, 1, ',', '.') }}</span>
                        <span class="rate__stars" role="img" aria-label="{{ number_format($rata, 1, ',', '.') }} dari 5 bintang">{{ str_repeat('★', $penuh) }}<span class="rate__stars--off">{{ str_repeat('★', 5 - $penuh) }}</span></span>
                    </div>
                    <div class="rate__meta">dari {{ $k['data']['jumlah'] }} penilaian {{ $k['ket'] }}</div>
                    <div class="rate__bars">
                        @foreach($k['data']['sebaran'] as $bintang => $persen)
                            <div class="rate__bar">
                                <span>{{ $bintang }}</span>
                                <div class="rate__track"><div class="rate__fill" style="width: {{ $persen }}%"></div></div>
                                <span class="rate__pct">{{ $persen }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rate__stats">
            <div><strong>{{ $penilaian['total'] }}</strong>penilaian dari kedua pihak</div>
            <div><strong>{{ $penilaian['selesai'] }}</strong>pekerjaan telah diselesaikan</div>
            <div><strong>{{ $penilaian['persen4'] }}%</strong>penilaian bernilai 4 bintang ke atas</div>
        </div>

        @if(count($penilaian['kategori']) > 0)
            <p class="rate__tagtitle">Yang sering disebut pengguna</p>
            <div class="rate__tags">
                @foreach($penilaian['kategori'] as $kat)
                    <span>{{ $kat }}</span>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif

{{-- ============ KEAHLIAN ============ --}}
<section class="section section--tint">
    <div class="container">
        <div class="skills__head">
            <div>
                <p class="eyebrow">Keahlian</p>
                <h2 class="section__title" style="margin-bottom:0">Pekerjaan yang banyak dicari.</h2>
            </div>
            <a href="/register" class="btn-solid">Mulai dari akun Anda</a>
        </div>

        <div class="skills__grid">
            <a href="/login" class="skill">
                <img src="{{ asset('img/landing/ahli-cat.jpg') }}" alt="Tukang cat mengecat dinding" loading="lazy">
                <div class="skill__text"><h3>Tukang Cat</h3><p>Pengecatan dinding dan bangunan.</p></div>
            </a>
            <a href="/login" class="skill">
                <img src="{{ asset('img/landing/ahli-ledeng.jpg') }}" alt="Tukang ledeng memperbaiki pipa" loading="lazy">
                <div class="skill__text"><h3>Tukang Ledeng</h3><p>Perbaikan dan pemasangan pipa.</p></div>
            </a>
            <a href="/login" class="skill">
                <img src="{{ asset('img/landing/ahli-kebun.jpg') }}" alt="Tukang kebun mendorong gerobak" loading="lazy">
                <div class="skill__text"><h3>Tukang Kebun</h3><p>Perawatan taman dan halaman.</p></div>
            </a>
            <a href="/login" class="skill">
                <img src="{{ asset('img/landing/ahli-kurir.jpg') }}" alt="Kurir mengantar barang dengan sepeda motor" loading="lazy">
                <div class="skill__text"><h3>Kurir Antar Barang</h3><p>Pengantaran barang di dalam kota.</p></div>
            </a>
        </div>
    </div>
</section>

{{-- ============ AJAKAN ============ --}}
<section class="section cta">
    <div class="container">
        <h2>Mulai dari akun yang terverifikasi.</h2>
        <p>Daftar sebagai pencari kerja atau pemberi kerja, lengkapi data, lalu gunakan layanan setelah akun diverifikasi.</p>
        <div class="cta__btns">
            <a href="/register" class="btn-light">Daftar Sekarang</a>
            <a href="/about" class="btn-line">Pelajari Lebih Lanjut</a>
        </div>
    </div>
</section>

<script>
    (function () {
        var slides = document.querySelectorAll('.hero__slide');
        var box = document.getElementById('heroDots');
        var hero = document.getElementById('hero');
        var i = 0, timer = null, dots = [];

        slides.forEach(function (_, n) {
            var d = document.createElement('button');
            d.type = 'button';
            d.className = 'hero__dot' + (n === 0 ? ' is-on' : '');
            d.setAttribute('aria-label', 'Foto ' + (n + 1));
            d.addEventListener('click', function () { show(n); restart(); });
            box.appendChild(d); dots.push(d);
        });

        function show(n) {
            slides[i].classList.remove('is-on'); dots[i].classList.remove('is-on');
            i = n;
            slides[i].classList.add('is-on'); dots[i].classList.add('is-on');
        }
        function next() { show((i + 1) % slides.length); }
        function start() { if (!timer) { timer = setInterval(next, 2000); } }
        function stop() { clearInterval(timer); timer = null; }
        function restart() { stop(); start(); }

        hero.addEventListener('mouseenter', stop);
        hero.addEventListener('mouseleave', start);
        hero.addEventListener('focusin', stop);
        hero.addEventListener('focusout', start);
        document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
        start();
    })();
</script>
@endsection
