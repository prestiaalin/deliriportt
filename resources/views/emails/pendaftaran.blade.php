<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pendaftaran Akun Berhasil</title>
</head>
<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fb;padding:24px 12px;">
<tr><td align="center">

    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dde5ef;border-radius:10px;overflow:hidden;">

        {{-- Header --}}
        <tr>
            <td style="background:#0f2f57;padding:24px 28px;">
                <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#9fb8d6;">{{ $instansi['bandara'] }}</div>
                <div style="font-size:20px;font-weight:bold;color:#ffffff;margin-top:6px;">Sistem Manajemen Logbook Deliriport</div>
                <div style="height:3px;width:46px;background:#c9a14a;margin-top:12px;"></div>
            </td>
        </tr>

        {{-- Isi --}}
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 14px;font-size:15px;">Yth. <strong>{{ $user->nama }}</strong>,</p>

                <p style="margin:0 0 14px;font-size:15px;line-height:1.65;">
                    <strong>Selamat, pendaftaran akun Anda telah berhasil kami terima.</strong>
                    Anda terdaftar sebagai <strong>Petugas</strong> pada {{ $instansi['unit'] }}
                    di {{ $instansi['bandara'] }}.
                </p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #dde5ef;border-radius:8px;margin:18px 0;">
                    <tr><td style="padding:10px 14px;background:#f1f5f9;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#0f2f57;border-bottom:1px solid #dde5ef;">Data Pendaftaran</td></tr>
                    <tr><td style="padding:12px 14px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6;">
                            <tr><td width="140" style="color:#64748b;padding:3px 0;">Nama Lengkap</td><td style="padding:3px 0;">: {{ $user->nama }}</td></tr>
                            <tr><td style="color:#64748b;padding:3px 0;">Username</td><td style="padding:3px 0;">: {{ $user->username }}</td></tr>
                            <tr><td style="color:#64748b;padding:3px 0;">Email</td><td style="padding:3px 0;">: {{ $user->email }}</td></tr>
                            <tr><td style="color:#64748b;padding:3px 0;">No. HP</td><td style="padding:3px 0;">: {{ $user->no_hp }}</td></tr>
                            <tr><td style="color:#64748b;padding:3px 0;">Unit Kerja</td><td style="padding:3px 0;">: {{ $user->unit_kerja }}</td></tr>
                            <tr><td style="color:#64748b;padding:3px 0;">Waktu Daftar</td><td style="padding:3px 0;">: {{ \App\Support\Tanggal::indo(now(), true) }}</td></tr>
                        </table>
                    </td></tr>
                </table>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff8e6;border:1px solid #f0d9a0;border-radius:8px;margin:0 0 18px;">
                    <tr><td style="padding:12px 14px;font-size:14px;line-height:1.6;color:#6b4e0a;">
                        <strong>Status akun: Menunggu persetujuan Supervisor.</strong><br>
                        Akun Anda belum dapat digunakan untuk login sampai disetujui dan diaktifkan oleh Supervisor.
                    </td></tr>
                </table>

                <p style="margin:0 0 6px;font-size:14px;font-weight:bold;">Langkah selanjutnya</p>
                <ol style="margin:0 0 18px;padding-left:20px;font-size:14px;line-height:1.7;">
                    <li>Tunggu proses persetujuan oleh Supervisor.</li>
                    <li>Setelah akun aktif, login menggunakan username dan password yang Anda daftarkan.</li>
                    <li>Mulai mencatat kegiatan harian pada menu Logbook.</li>
                </ol>

                <p style="margin:0 0 6px;font-size:13px;line-height:1.6;color:#64748b;">
                    Demi keamanan, password Anda tidak dicantumkan dalam email ini.
                    Jika Anda tidak merasa melakukan pendaftaran, abaikan email ini dan beri tahu Supervisor.
                </p>
            </td>
        </tr>

        {{-- Footer --}}
        <tr>
            <td style="background:#f1f5f9;padding:16px 28px;border-top:1px solid #dde5ef;font-size:12px;line-height:1.6;color:#64748b;text-align:center;">
                {{ $instansi['nama'] }}<br>
                {{ $instansi['unit'] }} · {{ $instansi['bandara'] }}<br>
                Email ini dikirim otomatis, mohon tidak membalas.
            </td>
        </tr>
    </table>

</td></tr>
</table>
</body>
</html>
