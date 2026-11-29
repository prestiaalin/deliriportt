<?php
session_start();

// Jika sudah login, arahkan ke dashboard sesuai role
if (isset($_SESSION['id_user']) && isset($_SESSION['role'])) {

    if ($_SESSION['role'] === 'Admin') {
        header("Location: dashboard_admin.php");
        exit();
    } elseif ($_SESSION['role'] === 'Petugas') {
        header("Location: dashboard_petugas.php");
        exit();
    } elseif ($_SESSION['role'] === 'Supervisor') {
        header("Location: dashboard_supervisor.php");
        exit();
    }
}

$pesan = "";
$tipe = "";

if (isset($_GET['pesan'])) {
    $pesan = htmlspecialchars($_GET['pesan']);

    if (isset($_GET['tipe'])) {
        $tipe = htmlspecialchars($_GET['tipe']);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Manajemen Logbook Deliriport</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Variabel desain & dasar
           ========================================================== */
        :root {
            --navy: #0F2747;
            --navy-900: #0A1B33;
            --green: #16A36A;
            --green-600: #0E8C5A;
            --green-light: #2ECC8F;
            --white: #FFFFFF;
            --bg: #F4F7FB;
            --text: #1E293B;
            --muted: #64748B;
            --border: #D5DEEA;

            --font: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            font-family: var(--font);
            font-size: 16px;
            line-height: 1.6;
            color: var(--text);
            background: var(--navy-900);
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, p { margin: 0; }

        a {
            color: var(--green);
            text-decoration: none;
            font-weight: 600;
        }

        a:hover { color: var(--green-600); text-decoration: underline; }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* ==========================================================
           Halaman login
           Lapisan latar (atas ke bawah):
           1) overlay gelap  2) foto bandara (opsional)
           3) cahaya matahari terbenam  4) langit (cadangan bila foto belum ada)
           ========================================================== */
        .login-page {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 460px minmax(0, 1.1fr);
            align-items: center;
            min-height: 100vh;
            background-color: var(--navy-900);
            background-image:
                linear-gradient(90deg,
                    rgba(10, 27, 51, 0.97) 0%,
                    rgba(15, 39, 71, 0.93) 30%,
                    rgba(15, 39, 71, 0.55) 55%,
                    rgba(15, 39, 71, 0.12) 100%),
                url('assets/img/bandara.jpg'),
                radial-gradient(ellipse at 88% 64%, rgba(255, 168, 88, 0.55), transparent 48%),
                linear-gradient(180deg, #16305a 0%, #35598a 40%, #d98a55 64%, #22344f 65%, #14223a 100%);
            background-size: cover;
            background-position: center right;
            background-repeat: no-repeat;
        }

        /* ---------- Panel kiri (branding) ---------- */
        .login-brand {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-self: stretch;
            justify-content: space-between;
            gap: 40px;
            padding: 64px 24px 40px clamp(32px, 7vw, 112px);
            color: var(--white);
        }

        .brand-lockup {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .brand-mark {
            display: grid;
            place-items: center;
            width: 66px;
            height: 66px;
            flex: 0 0 66px;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, #0E8C5A);
            border-radius: 18px;
            box-shadow: 0 12px 28px rgba(22, 163, 106, 0.35);
        }

        .brand-mark svg { width: 34px; height: 34px; }

        .brand-name {
            display: block;
            font-size: 42px;
            font-weight: 700;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        .brand-name span { color: var(--green-light); }

        .brand-tagline {
            display: block;
            margin-top: 8px;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.82);
        }

        .brand-body { margin-top: 8px; }

        .brand-body h1 {
            max-width: 460px;
            font-size: clamp(30px, 3vw, 42px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.015em;
            color: var(--white);
        }

        .brand-body h1 span { color: var(--green-light); }

        .brand-desc {
            max-width: 420px;
            margin-top: 22px;
            font-size: 15.5px;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.85);
        }

        .feature-list {
            display: flex;
            flex-wrap: wrap;
            gap: 18px 26px;
            margin-top: 38px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
        }

        .feature-icon {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            color: var(--green-light);
            background: rgba(22, 163, 106, 0.20);
            border: 1px solid rgba(46, 204, 143, 0.28);
            border-radius: 11px;
        }

        .feature-icon svg { width: 20px; height: 20px; }

        .brand-footer {
            max-width: 440px;
            font-size: 12.5px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.6);
        }

        /* ---------- Kartu login ---------- */
        .login-card-wrap {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: center;
            padding: 32px 0;
        }

        .login-card {
            width: 100%;
            max-width: 460px;
            padding: 38px 40px 32px;
            background: var(--white);
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(5, 14, 30, 0.45);
        }

        .card-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
        }

        .card-brand .brand-mark {
            width: 46px;
            height: 46px;
            flex-basis: 46px;
            border-radius: 13px;
            box-shadow: none;
        }

        .card-brand .brand-mark svg { width: 24px; height: 24px; }

        .card-brand .brand-name {
            font-size: 30px;
            color: var(--navy);
        }

        .card-brand .brand-name span { color: var(--green); }

        .card-brand .brand-tagline {
            margin-top: 4px;
            font-size: 8.5px;
            letter-spacing: 0.18em;
            color: var(--navy);
        }

        .login-card h2 {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .login-subtitle {
            margin: 6px 0 24px;
            font-size: 14.5px;
            color: var(--muted);
        }

        /* ---------- Alert ---------- */
        .alert {
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 14px;
            line-height: 1.5;
            border: 1px solid transparent;
            border-radius: 10px;
        }

        .alert-danger  { color: #991B1B; background: #FEF2F2; border-color: #FECACA; }
        .alert-success { color: #065F46; background: #ECFDF5; border-color: #A7F3D0; }

        /* ---------- Input ---------- */
        .field { margin-bottom: 16px; }

        .input-wrap { position: relative; }

        .input-wrap > svg {
            position: absolute;
            top: 50%;
            left: 15px;
            width: 18px;
            height: 18px;
            transform: translateY(-50%);
            color: #475569;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            height: 50px;
            padding: 0 16px 0 44px;
            font-family: inherit;
            font-size: 15px;
            color: var(--text);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(15, 39, 71, 0.04);
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .form-control::placeholder { color: #94A3B8; }

        .form-control:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.16);
        }

        .input-wrap.has-toggle .form-control { padding-right: 48px; }

        .toggle-pw {
            position: absolute;
            top: 50%;
            right: 8px;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            padding: 0;
            color: #64748B;
            background: transparent;
            border: 0;
            border-radius: 8px;
            transform: translateY(-50%);
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }

        .toggle-pw:hover { color: var(--navy); background: rgba(15, 39, 71, 0.07); }
        .toggle-pw:focus-visible { outline: 2px solid var(--green); outline-offset: 1px; }
        .toggle-pw svg { width: 19px; height: 19px; }
        .toggle-pw .icon-eye-off { display: none; }
        .toggle-pw.is-visible .icon-eye { display: none; }
        .toggle-pw.is-visible .icon-eye-off { display: block; }

        /* ---------- Tombol ---------- */
        .btn-login {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            height: 50px;
            margin-top: 6px;
            font-family: inherit;
            font-size: 16px;
            font-weight: 600;
            color: var(--white);
            background: linear-gradient(135deg, #16A36A 0%, #0E8C5A 100%);
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(22, 163, 106, 0.28);
            transition: filter .15s ease, box-shadow .15s ease, transform .05s ease;
        }

        .btn-login svg { width: 19px; height: 19px; }

        .btn-login:hover {
            filter: brightness(0.93);
            box-shadow: 0 10px 22px rgba(22, 163, 106, 0.38);
        }

        .btn-login:active { transform: translateY(1px); }

        .btn-login:focus-visible { outline: 3px solid rgba(22, 163, 106, 0.35); outline-offset: 2px; }

        .btn-login:disabled {
            opacity: 0.85;
            cursor: wait;
            filter: none;
        }

        .btn-login .spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            border-top-color: var(--white);
            border-radius: 50%;
            animation: putar .7s linear infinite;
        }

        .btn-login.is-loading .spinner { display: block; }
        .btn-login.is-loading .icon-login { display: none; }

        @keyframes putar { to { transform: rotate(360deg); } }

        /* ---------- Divider & footer kartu ---------- */
        .divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 22px 0 16px;
            font-size: 13px;
            color: var(--muted);
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .register-text {
            font-size: 14px;
            text-align: center;
            color: var(--muted);
        }

        .secure-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 18px;
            font-size: 12.5px;
            color: #334155;
        }

        .secure-note svg { width: 15px; height: 15px; color: var(--green); }

        /* ==========================================================
           Responsif
           ========================================================== */
        @media (max-width: 1200px) {
            .login-page { grid-template-columns: minmax(0, 1fr) 460px; }
            .login-card-wrap { padding-right: 32px; }
        }

        @media (max-width: 960px) {
            .login-page {
                grid-template-columns: 1fr;
                justify-items: center;
                background-image:
                    linear-gradient(180deg, rgba(10, 27, 51, 0.88) 0%, rgba(15, 39, 71, 0.80) 100%),
                    url('assets/img/bandara.jpg'),
                    radial-gradient(ellipse at 80% 70%, rgba(255, 168, 88, 0.45), transparent 50%),
                    linear-gradient(180deg, #16305a 0%, #35598a 40%, #d98a55 64%, #22344f 65%, #14223a 100%);
            }

            .login-brand { display: none; }

            .login-card-wrap {
                width: 100%;
                padding: 28px 20px;
            }

            .login-card { max-width: 440px; }
        }

        @media (max-width: 480px) {
            .login-card { padding: 28px 22px 24px; }
            .card-brand { margin-bottom: 24px; }
            .card-brand .brand-name { font-size: 26px; }
            .login-card h2 { font-size: 23px; }
        }

        /* ==========================================================
           Layar penuh tanpa scroll (menyesuaikan tinggi layar)
           ========================================================== */
        html, body { height: 100%; }

        body { overflow: hidden; }

        .login-page {
            height: 100vh;
            height: 100dvh;
            min-height: 0;
            overflow: hidden;
            grid-template-rows: minmax(0, 1fr);
        }

        /* Panel kiri */
        .login-brand {
            min-height: 0;
            gap: clamp(16px, 3vh, 40px);
            padding: clamp(24px, 6vh, 64px) 24px clamp(20px, 4vh, 40px) clamp(32px, 7vw, 112px);
        }

        .brand-mark {
            width: clamp(48px, 7.5vh, 66px);
            height: clamp(48px, 7.5vh, 66px);
            flex-basis: clamp(48px, 7.5vh, 66px);
        }

        .brand-name { font-size: clamp(30px, 5vh, 42px); }

        .brand-body h1 { font-size: clamp(26px, 5vh, 42px); }

        .brand-desc {
            margin-top: clamp(10px, 2.4vh, 22px);
            font-size: clamp(13px, 1.9vh, 15.5px);
        }

        .feature-list { margin-top: clamp(16px, 4vh, 38px); }

        /* Kartu login */
        .login-card {
            padding: clamp(20px, 4vh, 38px) clamp(24px, 3vw, 40px) clamp(18px, 3vh, 32px);
        }

        .card-brand { margin-bottom: clamp(14px, 3vh, 30px); }

        .card-brand .brand-mark {
            width: clamp(38px, 5.6vh, 46px);
            height: clamp(38px, 5.6vh, 46px);
            flex-basis: clamp(38px, 5.6vh, 46px);
        }

        .card-brand .brand-name { font-size: clamp(24px, 3.8vh, 30px); }

        .login-card h2 { font-size: clamp(21px, 3.4vh, 26px); }

        .login-subtitle { margin: 6px 0 clamp(14px, 2.8vh, 24px); }

        .field { margin-bottom: clamp(10px, 1.8vh, 16px); }

        .form-control,
        .btn-login { height: clamp(42px, 6vh, 50px); }

        .divider { margin: clamp(12px, 2.4vh, 22px) 0 clamp(10px, 2vh, 16px); }

        .secure-note { margin-top: clamp(10px, 2vh, 18px); }

        @media (min-width: 961px) {
            .login-card-wrap { padding-top: 0; padding-bottom: 0; }
        }

        @media (max-width: 960px) {
            .login-card-wrap { padding-top: 16px; padding-bottom: 16px; }
        }

        /* Layar pendek: sembunyikan elemen dekoratif agar tetap muat */
        @media (max-height: 640px) {
            .feature-list,
            .brand-desc { display: none; }
        }

        @media (max-height: 540px) {
            .brand-footer,
            .card-brand .brand-tagline { display: none; }
        }

        /* Layar sangat pendek (misalnya ponsel landscape): izinkan scroll
           agar form tidak terpotong */
        @media (max-height: 460px) {
            body { overflow: auto; }
            .login-page { height: auto; min-height: 100vh; overflow: visible; }
        }
    </style>
</head>
<body>

<main class="login-page">

    <!-- ================= Panel kiri: branding ================= -->
    <section class="login-brand">

        <div>
            <div class="brand-lockup">
                <div class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>
                    </svg>
                </div>
                <div>
                    <span class="brand-name">Deli<span>Track</span></span>
                    <span class="brand-tagline">Deliriport Tracking System</span>
                </div>
            </div>

            <div class="brand-body">
                <h1>Logbook Management for a <span>Safer Airport</span></h1>
                <p class="brand-desc">
                    Sistem manajemen logbook yang membantu pencatatan aktivitas, pemantauan pekerjaan,
                    dan pengelolaan laporan di lingkungan Airport Technical Deliriport.
                </p>

                <div class="feature-list">
                    <div class="feature">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <path d="M14 2v6h6"/>
                                <path d="M16 13H8"/>
                                <path d="M16 17H8"/>
                                <path d="M10 9H8"/>
                            </svg>
                        </div>
                        <span>Logbook<br>Terpadu</span>
                    </div>

                    <div class="feature">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                <path d="M9 12l2 2 4-4"/>
                            </svg>
                        </div>
                        <span>Data<br>Aman</span>
                    </div>

                    <div class="feature">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 20V10"/>
                                <path d="M12 20V4"/>
                                <path d="M6 20v-6"/>
                            </svg>
                        </div>
                        <span>Monitoring<br>Real-time</span>
                    </div>
                </div>
            </div>
        </div>

        <p class="brand-footer">
            &copy; <?php echo date('Y'); ?> DeliTrack | Deliriport Tracking System<br>
            Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang
        </p>
    </section>

    <!-- ================= Kartu login ================= -->
    <section class="login-card-wrap">
        <div class="login-card">

            <div class="card-brand">
                <div class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>
                    </svg>
                </div>
                <div>
                    <span class="brand-name">Deli<span>Track</span></span>
                    <span class="brand-tagline">Deliriport Tracking System</span>
                </div>
            </div>

            <h2>Selamat Datang &#128075;</h2>
            <p class="login-subtitle">Silakan masuk ke akun Anda untuk melanjutkan</p>

            <?php if ($pesan != ""): ?>
                <div class="alert <?php echo ($tipe === 'sukses' || $tipe === 'success') ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                    <?php echo $pesan; ?>
                </div>
            <?php endif; ?>

            <form action="proses_login.php" method="POST" id="formLogin">

                <div class="field">
                    <label class="sr-only" for="username">Username</label>
                    <div class="input-wrap">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4 0-8 2-8 5v2h16v-2c0-3-4-5-8-5z"/>
                        </svg>
                        <input class="form-control" type="text" id="username" name="username" placeholder="Username" autocomplete="username" required>
                    </div>
                </div>

                <div class="field">
                    <label class="sr-only" for="password">Password</label>
                    <div class="input-wrap has-toggle">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zM9.5 7a2.5 2.5 0 0 1 5 0v2h-5V7z"/>
                        </svg>
                        <input class="form-control" type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" required>

                        <button type="button" class="toggle-pw" id="togglePassword" aria-label="Tampilkan password">
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                <path d="M1 1l22 22"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btnLogin">
                    <svg class="icon-login" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                    </svg>
                    <span class="spinner" aria-hidden="true"></span>
                    <span class="btn-text">Login</span>
                </button>

            </form>

            <div class="divider">atau</div>

            <p class="register-text">
                Belum punya akun?
                <a href="daftar.php">Daftar di sini</a>
            </p>

            <p class="secure-note">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4zm-1.2 14.6L7 11.8l1.4-1.4 2.4 2.4 4.8-4.8 1.4 1.4-6.2 6.2z"/>
                </svg>
                Hanya untuk pengguna yang berwenang
            </p>

        </div>
    </section>

</main>

<script>
    (function () {
        var form  = document.getElementById('formLogin');
        var btn   = document.getElementById('btnLogin');
        var teks  = btn.querySelector('.btn-text');
        var toggle = document.getElementById('togglePassword');
        var input  = document.getElementById('password');

        // Tombol mata: tampilkan / sembunyikan password
        toggle.addEventListener('click', function () {
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            toggle.classList.toggle('is-visible', tampil);
            toggle.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            input.focus();
        });

        // Tombol Login: tampilkan status memproses setelah form lolos validasi
        form.addEventListener('submit', function () {
            setTimeout(function () {
                btn.disabled = true;
                btn.classList.add('is-loading');
                teks.textContent = 'Memproses...';
            }, 0);
        });

        // Kembalikan tombol jika pengguna menekan tombol Back di browser
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                btn.disabled = false;
                btn.classList.remove('is-loading');
                teks.textContent = 'Login';
            }
        });
    })();
</script>

</body>
</html>