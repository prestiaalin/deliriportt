<?php
session_start();

$pesan = "";

if (isset($_GET['pesan'])) {
    $pesan = htmlspecialchars(
        $_GET['pesan'],
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - DeliTrack</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #0F2747;
            --navy-light: #193B60;
            --navy-900: #0A1B33;
            --green: #16A36A;
            --green-dark: #108354;
            --background: #F4F7FB;
            --text: #1E293B;
            --muted: #64748B;
            --border: #DCE4EE;
            --white: #FFFFFF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            color: var(--text);

            /* Latar navy sama dengan halaman login */
            background-color: var(--navy-900);
            background-image:
                radial-gradient(circle at 100% 18%, rgba(22, 163, 106, 0.20), transparent 40%),
                radial-gradient(circle at 0% 100%, rgba(22, 163, 106, 0.10), transparent 38%),
                linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                linear-gradient(160deg, #16345F 0%, #0F2747 55%, #0A1B33 100%);
            background-size: auto, auto, 44px 44px, 44px 44px, auto;
            background-attachment: fixed;
        }

        .register-container {
            width: 100%;
            max-width: 540px;
            padding: 26px 32px;
            margin: auto;
            background: var(--white);
            border: 1px solid rgba(220, 228, 238, 0.9);
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(5, 14, 30, 0.45);
        }

        /* Identitas DeliTrack */

        .brand {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 11px;
            background: linear-gradient(135deg, var(--green), #087F70);
            color: var(--white);
            font-size: 20px;
        }

        .brand-name {
            color: var(--navy);
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand-name span {
            color: var(--green);
        }

        .brand-subtitle {
            margin-top: 2px;
            color: var(--muted);
            font-size: 9px;
            letter-spacing: 1.2px;
        }

        /* Judul */

        .register-header {
            margin-bottom: 16px;
            text-align: center;
        }

        .register-header h1 {
            margin-bottom: 5px;
            color: var(--navy);
            font-size: 21px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .register-header p {
            color: var(--muted);
            font-size: 12.5px;
            line-height: 1.55;
        }

        /* Pesan sistem */

        .message {
            margin-bottom: 14px;
            padding: 10px 12px;
            border: 1px solid #F3CACA;
            border-radius: 8px;
            background: #FFF3F2;
            color: #B42318;
            font-size: 12.5px;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        /* Formulir */

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 11px 14px;
        }

        .form-group {
            min-width: 0;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: var(--navy);
            font-size: 12px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            height: 40px;
            padding: 9px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            outline: none;
            background: #FCFDFE;
            color: var(--text);
            font-family: inherit;
            font-size: 13px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-group input::placeholder {
            color: #94A3B8;
        }

        .form-group input:hover {
            border-color: #A8B8CA;
        }

        .form-group input:focus {
            border-color: var(--green);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(22, 163, 106, 0.10);
        }

        /* Tombol daftar */

        .btn-register {
            width: 100%;
            min-height: 42px;
            margin-top: 16px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--green), #087F70);
            color: var(--white);
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 6px 15px rgba(22, 163, 106, 0.16);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-register:hover {
            background: linear-gradient(135deg, var(--green-dark), #06695D);
            transform: translateY(-1px);
            box-shadow: 0 9px 20px rgba(22, 163, 106, 0.22);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        /* Tautan login */

        .login-link {
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #EDF1F6;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .login-link a {
            color: var(--green);
            font-weight: 700;
            text-decoration: none;
        }

        .login-link a:hover {
            color: var(--green-dark);
            text-decoration: underline;
        }

        /* Laptop dengan tinggi layar terbatas */

        @media (max-height: 760px) and (min-width: 600px) {
            body {
                padding: 10px;
            }

            .register-container {
                padding: 18px 28px;
            }

            .brand {
                margin-bottom: 9px;
            }

            .brand-icon {
                width: 36px;
                height: 36px;
                font-size: 18px;
            }

            .brand-name {
                font-size: 22px;
            }

            .register-header {
                margin-bottom: 11px;
            }

            .register-header h1 {
                font-size: 19px;
            }

            .register-header p {
                font-size: 12px;
            }

            .form-grid {
                gap: 8px 12px;
            }

            .form-group label {
                margin-bottom: 4px;
            }

            .form-group input {
                height: 36px;
            }

            .btn-register {
                min-height: 38px;
                margin-top: 12px;
            }

            .login-link {
                margin-top: 10px;
                padding-top: 8px;
            }
        }

        /* Tablet dan ponsel */

        @media (max-width: 599px) {
            body {
                padding: 14px;
            }

            .register-container {
                max-width: 440px;
                padding: 22px 18px;
                border-radius: 16px;
            }

            .brand {
                margin-bottom: 16px;
            }

            .register-header h1 {
                font-size: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .form-group.full-width {
                grid-column: auto;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                transition: none !important;
            }
        }
    </style>
</head>

<body>

    <main class="register-container">

        <div class="brand">
            <div class="brand-icon" aria-hidden="true">✈</div>

            <div>
                <div class="brand-name">Deli<span>Track</span></div>
                <div class="brand-subtitle">
                    AIRPORT TECHNICAL SYSTEM
                </div>
            </div>
        </div>

        <header class="register-header">
            <h1>Buat Akun Baru</h1>
            <p>
                Daftarkan akun Anda untuk menggunakan
                sistem manajemen logbook DeliTrack.
            </p>
        </header>

        <?php if ($pesan !== ""): ?>
            <div class="message" role="alert">
                <?php echo $pesan; ?>
            </div>
        <?php endif; ?>

        <form action="proses_daftar.php" method="POST">

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Buat username"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Buat password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password">
                        Konfirmasi Password
                    </label>
                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        placeholder="Ulangi password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP</label>
                    <input
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        placeholder="Masukkan nomor HP"
                        autocomplete="tel"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="unit_kerja">Unit Kerja</label>
                    <input
                        type="text"
                        id="unit_kerja"
                        name="unit_kerja"
                        placeholder="Masukkan unit kerja"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="btn-register">
                Daftar Sekarang
            </button>

        </form>

        <div class="login-link">
            Sudah punya akun?
            <a href="login.php">Kembali ke Login</a>
        </div>

    </main>

</body>
</html>