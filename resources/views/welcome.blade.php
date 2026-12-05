<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal HRIS Kreasi Advertising untuk mengajukan cuti dan izin kerja.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <title>{{ config('app.name', 'HRIS') }} · Portal Layanan Karyawan</title>
    <style>
        :root {
            color-scheme: light;
            --brand: #1d4ed8;
            --brand-dark: #1e40af;
            --text: #131b2e;
            --muted: #64748b;
            --line: #e2e8f0;
            --canvas: #f8faff;
            /* tinggi header: padding 20px x2 + tombol 44px + border 1px */
            --header-h: 85px;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            background: var(--canvas);
            color: var(--text);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            line-height: 1.5;
        }

        a { color: inherit; text-decoration: none; }

        :focus-visible { outline: 2px solid #3b82f6; outline-offset: 3px; }

        #konten {
            flex: 1;
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        .skip-link {
            position: fixed;
            top: -60px;
            left: 12px;
            z-index: 100;
            border-radius: 8px;
            background: #fff;
            padding: 10px 14px;
            color: var(--brand);
            font-weight: 700;
        }

        .skip-link:focus { top: 12px; }

        .lp-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 24px;
            border-bottom: 1px solid #e5eaf3;
        }

        .lp-brand { display: inline-flex; align-items: center; gap: 12px; font-size: 19px; font-weight: 800; letter-spacing: -.03em; }

        .lp-brand span:last-child { color: var(--brand); }

        .lp-brand-mark {
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            border-radius: 10px;
            background: var(--brand);
            box-shadow: 0 3px 8px #1d4ed82e;
            color: #fff;
        }

        .lp-header-link, .lp-secondary, .lp-primary {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 9px;
            padding: 0 16px;
            font-size: 14px;
            font-weight: 700;
        }

        .lp-header-link { border: 1px solid #dce5f5; background: #fff; color: var(--brand); }

        .lp-header-link:hover, .lp-secondary:hover { background: #e8efff; }

        .lp-primary { background: var(--brand); color: #fff; box-shadow: 0 4px 12px #1d4ed830; }

        .lp-primary:hover { background: var(--brand-dark); }

        .lp-secondary { border: 1px solid #d4def0; background: #fff; color: #1741a5; }

        /* Hero mengisi tepat sisa layar di bawah header; isinya di tengah vertikal */
        .lp-hero {
            position: relative;
            display: grid;
            width: 100%;
            max-width: 1200px;
            min-height: calc(100vh - var(--header-h));
            min-height: calc(100dvh - var(--header-h));
            margin: 0 auto;
            gap: 48px;
            padding: 48px 24px;
            align-items: center;
            align-content: center;
        }

        .lp-hero::before {
            position: absolute;
            inset: 0 0 auto 38%;
            height: 100%;
            content: "";
            background: radial-gradient(ellipse at 65% 35%, #e3ebff 0%, #f8faff 55%);
            pointer-events: none;
        }

        .lp-hero-copy, .lp-preview { position: relative; z-index: 1; }

        .lp-hero-copy { max-width: 620px; }

        .lp-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #dae5ff;
            border-radius: 999px;
            background: #edf3ff;
            padding: 8px 12px;
            color: #31518a;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .lp-kicker::before { width: 8px; height: 8px; border-radius: 50%; background: var(--brand); content: ""; }

        h1, h2, h3, p { margin-top: 0; }

        h1, h2, h3 { font-family: "Plus Jakarta Sans", Inter, "Segoe UI", Arial, sans-serif; }

        h1 { margin: 20px 0 24px; font-size: clamp(2.5rem, 5vw, 4.5rem); line-height: 1.1; letter-spacing: -.055em; }

        h1 em { color: var(--brand); font-style: normal; }

        .lp-lede { max-width: 540px; margin-bottom: 32px; color: #526075; font-size: 17px; line-height: 1.8; }

        .lp-actions { display: flex; flex-wrap: wrap; gap: 12px; }

        .lp-hint { margin: 20px 0 0; color: var(--muted); font-size: 12px; }

        .lp-preview { width: 100%; max-width: 520px; margin: 0 auto; }

        .lp-preview::before {
            position: absolute;
            inset: -22px -26px;
            border-radius: 36px;
            background: linear-gradient(135deg, #dce7ff, #eef3ff 55%, #d4e3ff);
            content: "";
            transform: rotate(-4deg);
        }

        .lp-card {
            position: relative;
            overflow: hidden;
            border: 1px solid #dce5f5;
            border-radius: 18px;
            background: #fff;
            padding: 28px;
            box-shadow: 0 24px 75px #173b8220;
        }

        .lp-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px solid #e7ecf5; padding-bottom: 20px; }

        .lp-card-title { display: flex; align-items: center; gap: 12px; }

        .lp-card-icon { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 11px; background: #e8efff; color: var(--brand); }

        .lp-card-title strong { display: block; font-size: 14px; }

        .lp-card-title small { color: var(--muted); font-size: 12px; }

        .lp-badge { border-radius: 999px; background: #e8efff; padding: 5px 11px; color: var(--brand); font-size: 11px; font-weight: 700; }

        .lp-steps { margin: 24px 0 0; padding: 0; list-style: none; }

        .lp-steps li { display: flex; gap: 16px; }

        .lp-step-marker { display: flex; flex-direction: column; align-items: center; }

        .lp-step-number {
            display: grid;
            width: 36px;
            height: 36px;
            flex: none;
            place-items: center;
            border-radius: 50%;
            background: #e8efff;
            color: var(--brand);
            font-size: 12px;
            font-weight: 700;
        }

        .lp-steps li:last-child .lp-step-number { background: #dcfce7; color: #168048; }

        .lp-step-line { width: 1px; height: 36px; margin: 6px 0; background: #dce5f5; }

        .lp-step-label { padding-top: 8px; color: #334155; font-size: 14px; font-weight: 600; }

        .lp-note { display: flex; align-items: center; gap: 10px; margin-top: 28px; border-radius: 11px; background: #f5f8ff; padding: 12px 16px; color: #526075; font-size: 12px; }

        .lp-note::before { width: 8px; height: 8px; flex: none; border-radius: 50%; background: var(--brand); content: ""; }

        .lp-explore { width: 100%; border-top: 1px solid #e5eaf3; background: #fff; }

        .lp-explore-inner { width: 100%; max-width: 1200px; margin: 0 auto; padding: 72px 24px 80px; }

        .lp-eyebrow { margin-bottom: 12px; color: #526075; font-size: 11px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }

        .lp-explore h2 { max-width: 660px; margin-bottom: 12px; font-size: clamp(1.8rem, 3vw, 2.6rem); line-height: 1.2; letter-spacing: -.03em; }

        .lp-explore-lede { max-width: 420px; margin-bottom: 32px; color: var(--muted); font-size: 14px; }

        .lp-grid { display: grid; gap: 18px; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }

        .lp-feature { min-height: 145px; border: 1px solid var(--line); border-radius: 15px; background: #fff; padding: 22px; box-shadow: 0 3px 18px #1f2e4b08; transition: transform .18s ease, box-shadow .18s ease; }

        .lp-feature:hover { transform: translateY(-2px); box-shadow: 0 10px 24px #1f2e4b14; }

        .lp-feature-icon { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 10px; background: #e8efff; color: var(--brand); }

        .lp-feature h3 { margin: 18px 0 8px; font-size: 16px; }

        .lp-feature p { margin: 0; color: var(--muted); font-size: 13px; }

        footer { width: 100%; border-top: 1px solid #e5eaf3; background: #fff; padding: 24px; color: var(--muted); font-size: 12px; text-align: center; }

        @media (min-width: 900px) {
            .lp-hero { grid-template-columns: 1.05fr .95fr; gap: 64px; }
        }

        @media (max-width: 639px) {
            :root { --header-h: 77px; }
            .lp-header { padding: 16px; }
            .lp-hero, .lp-explore-inner { padding-right: 16px; padding-left: 16px; }
            .lp-hero { padding-top: 40px; padding-bottom: 48px; }
            .lp-hero::before { inset: 0; opacity: .5; }
            .lp-preview::before { inset: -10px; }
            .lp-card { padding: 20px; }
            .lp-actions a { width: 100%; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>

    <header class="lp-header">
        <a class="lp-brand" href="/" aria-label="HRIS, halaman awal">
            <span class="lp-brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14" />
                </svg>
            </span>
            <span>HR<span>IS</span></span>
        </a>
        <a class="lp-header-link" href="{{ route('filament.admin.auth.login') }}">
            Masuk
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </a>
    </header>

    <main id="konten">
        <section class="lp-hero" aria-labelledby="home-title">
            <div class="lp-hero-copy">
                <p class="lp-kicker">Portal layanan karyawan</p>
                <h1 id="home-title">Urus pengajuan kerja dengan <em>lebih mudah.</em></h1>
                <p class="lp-lede">Ajukan cuti dan izin dalam satu tempat. Ikuti proses persetujuan dan lihat catatannya kapan saja.</p>
                <div class="lp-actions">
                    <a class="lp-primary" href="{{ route('filament.admin.auth.login') }}">
                        Masuk ke HRIS
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </a>
                    <a class="lp-secondary" href="#jelajahi">Jelajahi fitur</a>
                </div>
                <p class="lp-hint">Gunakan akun karyawan yang diberikan Admin HR.</p>
            </div>

            <div class="lp-preview" aria-label="Alur pengajuan HRIS">
                <div class="lp-card">
                    <div class="lp-card-head">
                        <span class="lp-card-title">
                            <span class="lp-card-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="3" width="14" height="18" rx="2" />
                                    <path d="M9 8h6M9 12h6M9 16h3" />
                                </svg>
                            </span>
                            <span><strong>Alur pengajuan</strong><small>Sederhana dan jelas</small></span>
                        </span>
                        <span class="lp-badge">HRIS</span>
                    </div>
                    <ol class="lp-steps">
                        <li>
                            <span class="lp-step-marker"><span class="lp-step-number">01</span><span class="lp-step-line"></span></span>
                            <span class="lp-step-label">Pilih jenis pengajuan</span>
                        </li>
                        <li>
                            <span class="lp-step-marker"><span class="lp-step-number">02</span><span class="lp-step-line"></span></span>
                            <span class="lp-step-label">Isi rincian dan kirim</span>
                        </li>
                        <li>
                            <span class="lp-step-marker"><span class="lp-step-number">03</span></span>
                            <span class="lp-step-label">Pantau keputusan</span>
                        </li>
                    </ol>
                    <p class="lp-note">Setiap pengajuan tercatat untuk keperluan audit.</p>
                </div>
            </div>
        </section>

        <section class="lp-explore" id="jelajahi" aria-labelledby="explore-title">
            <div class="lp-explore-inner">
                <p class="lp-eyebrow">Yang bisa Anda lakukan</p>
                <h2 id="explore-title">Satu portal untuk kebutuhan kerja sehari-hari.</h2>
                <p class="lp-explore-lede">Pilih layanan yang tersedia setelah masuk ke akun Anda.</p>
                <div class="lp-grid">
                    <article class="lp-feature">
                        <span class="lp-feature-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z" /></svg>
                        </span>
                        <h3>Ajukan cuti</h3>
                        <p>Pilih jenis cuti, isi tanggal, lalu kirim pengajuan untuk disetujui.</p>
                    </article>
                    <article class="lp-feature">
                        <span class="lp-feature-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><path d="M14 2v6h6M9 13h6M9 17h4" /></svg>
                        </span>
                        <h3>Ajukan izin</h3>
                        <p>Catat izin dinas atau keperluan lain sesuai ketentuan perusahaan.</p>
                    </article>
                    <article class="lp-feature">
                        <span class="lp-feature-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                        </span>
                        <h3>Pantau status</h3>
                        <p>Lihat posisi pengajuan dan keputusan yang sudah diambil.</p>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <footer>HRIS · Portal layanan karyawan</footer>
</body>
</html>
