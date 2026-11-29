<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akun Anda Telah Aktif</title>
</head>
<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fb;padding:24px 12px;">
<tr><td align="center">

    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dde5ef;border-radius:10px;overflow:hidden;">

        <tr>
            <td style="background:#0f2f57;padding:24px 28px;">
                <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#9fb8d6;">{{ $instansi['bandara'] }}</div>
                <div style="font-size:20px;font-weight:bold;color:#ffffff;margin-top:6px;">Sistem Manajemen Logbook Deliriport</div>
                <div style="height:3px;width:46px;background:#c9a14a;margin-top:12px;"></div>
            </td>
        </tr>

        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 14px;font-size:15px;">Yth. <strong>{{ $user->nama }}</strong>,</p>

                <p style="margin:0 0 14px;font-size:15px;line-height:1.65;">
                    <strong>Pendaftaran Anda telah disetujui oleh Supervisor.</strong>
                    Akun Anda sebagai <strong>Petugas</strong> pada {{ $instansi['unit'] }} kini
                    <strong>aktif</strong> dan dapat digunakan untuk masuk ke sistem.
                </p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eaf7ef;border:1px solid #b9e2c7;border-radius:8px;margin:18px 0;">
                    <tr><td style="padding:12px 14px;font-size:14px;line-height:1.6;color:#17613a;">
                        <strong>Status akun: Aktif</strong><br>
                        Username Anda: <strong>{{ $user->username }}</strong>
                    </td></tr>
                </table>

                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 20px;">
                    <tr><td style="background:#0f2f57;border-radius:8px;">
                        <a href="{{ $urlLogin }}" style="display:inline-block;padding:12px 26px;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;">Masuk ke Sistem</a>
                    </td></tr>
                </table>

                <p style="margin:0 0 6px;font-size:13px;line-height:1.6;color:#64748b;">
                    Jika tombol tidak berfungsi, salin alamat berikut ke browser Anda:<br>
                    <span style="color:#164b8a;word-break:break-all;">{{ $urlLogin }}</span>
                </p>
                <p style="margin:14px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
                    Gunakan password yang Anda daftarkan saat registrasi. Demi keamanan, jangan membagikannya kepada siapa pun.
                </p>
            </td>
        </tr>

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
