<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tautan reset password DulAuto</title>
</head>
<body style="margin: 0; padding: 24px; color: #202a35; font-family: Arial, sans-serif; line-height: 1.6;">
    <main style="max-width: 600px; margin: 0 auto;">
        <h1 style="color: #174ea6; font-size: 24px;">Buat password baru</h1>
        <p>Halo {{ $name }},</p>
        <p>Kami menerima permintaan untuk membuat atau mengganti password akun DulAuto Anda.</p>
        <p style="margin: 28px 0;">
            <a href="{{ $resetUrl }}" style="display: inline-block; padding: 12px 20px; border-radius: 4px; background: #174ea6; color: #fff; text-decoration: none;">
                Buat password baru
            </a>
        </p>
        <p>Tautan ini hanya berlaku selama {{ $expirationMinutes }} menit. Jika tombol tidak berfungsi, salin tautan berikut ke browser Anda:</p>
        <p style="word-break: break-all;"><a href="{{ $resetUrl }}">{{ $resetUrl }}</a></p>
        <p>Jika Anda tidak meminta tautan ini, abaikan email ini. Password Anda tidak akan berubah.</p>
        <p>Hormat kami,<br>Tim DulAuto</p>
    </main>
</body>
</html>
