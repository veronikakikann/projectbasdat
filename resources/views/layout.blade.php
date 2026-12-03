<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Teman Kerja')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            /* ===== TEMA TEMAN KERJA (halaman publik, tampilan formal) ===== */
            --color-primary: #55B4EA;
            --color-primary-dark: #3D91C7;
            --color-navy: #12324A;          /* biru tua: header, footer, tombol utama */
            --color-navy-soft: #1D4A6B;
            --color-accent: #F5FF00;
            --color-secondary: #FF8A5B;

            --color-ink: #171717;
            --color-ink-soft: #5B6472;

            --color-bg: #FFFFFF;
            --color-tint: #EEF6FB;          /* latar bagian selang-seling */
            --color-surface: #FFFFFF;
            --color-border: #E3E8EE;

            --font-heading: 'Manrope', sans-serif;
            --font-body: 'Inter', sans-serif;
            --maxw: 1180px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }

        body {
            font-family: var(--font-body);
            color: var(--color-ink);
            background: var(--color-bg);
            line-height: 1.65;
        }

        a { text-decoration: none; color: inherit; }
        img { display: block; max-width: 100%; }

        .container { width: 100%; max-width: var(--maxw); margin: 0 auto; padding: 0 5%; }

        .eyebrow {
            font-family: var(--font-heading);
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--color-primary-dark);
            margin-bottom: 0.9rem;
        }

        .section { padding: clamp(3.5rem, 8vw, 6rem) 0; }
        .section--tint { background: var(--color-tint); }
        .section__title {
            font-family: var(--font-heading);
            font-weight: 800;
            font-size: clamp(1.7rem, 3.4vw, 2.4rem);
            line-height: 1.2;
            color: var(--color-navy);
            margin-bottom: 1rem;
        }
        .section__lead { color: var(--color-ink-soft); font-size: 1.05rem; max-width: 62ch; }

        /* ---------- Tombol ---------- */
        .btn-solid, .btn-line, .btn-light {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 0.8rem 1.7rem; border-radius: 6px;
            font-family: var(--font-body); font-weight: 600; font-size: 0.95rem;
            border: 1.5px solid transparent; cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        .btn-solid { background: var(--color-navy); color: #fff; }
        .btn-solid:hover { background: var(--color-navy-soft); }
        .btn-light { background: #fff; color: var(--color-navy); }
        .btn-light:hover { background: var(--color-tint); }
        .btn-line { border-color: rgba(255, 255, 255, 0.75); color: #fff; }
        .btn-line:hover { background: rgba(255, 255, 255, 0.14); }

        /* ---------- Navbar ---------- */
        .navbar {
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem 2rem; flex-wrap: wrap;
            padding: 1rem 5%;
            background: #fff;
            border-bottom: 1px solid var(--color-border);
            position: sticky; top: 0; z-index: 50;
        }
        .navbar__brand {
            font-family: var(--font-heading); font-weight: 800; font-size: 1.3rem;
            color: var(--color-navy); letter-spacing: -0.01em;
        }
        .navbar__brand span { color: var(--color-primary-dark); }
        .navbar__menu { display: flex; gap: 2.2rem; align-items: center; }
        .navbar__menu a {
            font-weight: 500; font-size: 0.95rem; color: var(--color-ink-soft);
            position: relative; padding: 0.35rem 0; transition: color 0.15s ease;
        }
        .navbar__menu a:hover, .navbar__menu a.is-active { color: var(--color-navy); }
        .navbar__menu a.is-active::after {
            content: ''; position: absolute; left: 0; right: 0; bottom: 0;
            height: 2px; background: var(--color-primary-dark);
        }
        .navbar__login {
            display: inline-flex; align-items: center; padding: 0.55rem 1.4rem;
            background: var(--color-navy); color: #fff; font-weight: 600; font-size: 0.9rem;
            border-radius: 6px; transition: background 0.15s ease;
        }
        .navbar__login:hover { background: var(--color-navy-soft); }

        @media (max-width: 780px) {
            .navbar__menu { order: 3; width: 100%; justify-content: center; gap: 1.6rem; padding-top: 0.2rem; }
        }

        /* ---------- Footer ---------- */
        .footer { background: var(--color-navy); color: rgba(255, 255, 255, 0.82); font-size: 0.9rem; }
        .footer__grid {
            display: grid; grid-template-columns: 1.6fr 1fr 1fr; gap: 2.5rem;
            padding: 3.5rem 0 2.5rem;
        }
        .footer__brand { font-family: var(--font-heading); font-weight: 800; font-size: 1.3rem; color: #fff; margin-bottom: 0.8rem; }
        .footer__brand span { color: var(--color-primary); }
        .footer h4 { font-family: var(--font-heading); font-size: 0.8rem; letter-spacing: 0.12em; text-transform: uppercase; color: #fff; margin-bottom: 0.9rem; }
        .footer ul { list-style: none; display: grid; gap: 0.5rem; }
        .footer a:hover { color: #fff; text-decoration: underline; }
        .footer__bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            padding: 1.2rem 0 1.6rem; font-size: 0.78rem; color: rgba(255, 255, 255, 0.62);
            display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.6rem 2rem;
        }
        @media (max-width: 780px) { .footer__grid { grid-template-columns: 1fr; gap: 1.8rem; padding-top: 2.5rem; } }

        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } * { transition: none !important; } }
    </style>

    @yield('styles')
</head>
<body>

    <nav class="navbar">
        <a href="/" class="navbar__brand">Teman<span>Kerja</span></a>
        <div class="navbar__menu">
            <a href="/" class="{{ request()->is('/') ? 'is-active' : '' }}">Beranda</a>
            <a href="/about" class="{{ request()->is('about') ? 'is-active' : '' }}">Tentang Kami</a>
            <a href="/contact" class="{{ request()->is('contact') ? 'is-active' : '' }}">Kontak Kami</a>
        </div>
        <a href="/login" class="navbar__login">Masuk</a>
    </nav>

    @yield('content')

    <footer class="footer">
        <div class="container">
            <div class="footer__grid">
                <div>
                    <div class="footer__brand">Teman<span>Kerja</span></div>
                    <p>Bursa kerja harian dan lepas yang mempertemukan pencari kerja dan pemberi kerja berdasarkan keahlian dan lokasi.</p>
                </div>
                <div>
                    <h4>Halaman</h4>
                    <ul>
                        <li><a href="/">Beranda</a></li>
                        <li><a href="/about">Tentang Kami</a></li>
                        <li><a href="/contact">Kontak Kami</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Akun</h4>
                    <ul>
                        <li><a href="/login">Masuk</a></li>
                        <li><a href="/register">Daftar</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer__bottom">
                <span>&copy; {{ date('Y') }} Teman Kerja. Seluruh hak dilindungi.</span>
                <span>Foto: Swastik Arora, Jimmy Nilsson Masth, Matt Adams, Callum Hill, Bastian Cimander, Timur Shakerzianov, Fraem GmbH, Zero Vo, Anthony, dan Jerry Chen di Unsplash.</span>
            </div>
        </div>
    </footer>

</body>
</html>
