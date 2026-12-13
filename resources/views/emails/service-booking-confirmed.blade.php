<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemesanan servis dikonfirmasi - DulAuto</title>
</head>
<body style="margin: 0; padding: 24px; color: #202a35; font-family: Arial, sans-serif; line-height: 1.6;">
    <main style="max-width: 600px; margin: 0 auto;">
        <h1 style="color: #174ea6; font-size: 24px;">Pemesanan servis dikonfirmasi</h1>
        <p>Halo {{ $customerName }},</p>
        <p>Pemesanan servis DulAuto Anda sudah dikonfirmasi. Berikut detailnya:</p>
        <table style="width: 100%; border-collapse: collapse;">
            <tbody>
                <tr><th scope="row" style="padding: 8px; text-align: left;">Nomor pemesanan</th><td style="padding: 8px;">#{{ $bookingId }}</td></tr>
                <tr><th scope="row" style="padding: 8px; text-align: left;">Kendaraan</th><td style="padding: 8px;">{{ $vehicleName }}</td></tr>
                <tr><th scope="row" style="padding: 8px; text-align: left;">Layanan</th><td style="padding: 8px;">{{ $serviceName }}</td></tr>
                <tr><th scope="row" style="padding: 8px; text-align: left;">Tanggal servis</th><td style="padding: 8px;">{{ $serviceDate }}</td></tr>
                <tr><th scope="row" style="padding: 8px; text-align: left;">Perkiraan biaya</th><td style="padding: 8px;">{{ $fee }}</td></tr>
            </tbody>
        </table>
        <p>Silakan datang sesuai jadwal. Jika perlu mengubah jadwal, hubungi tim DulAuto.</p>
        <p>Hormat kami,<br>Tim DulAuto</p>
    </main>
</body>
</html>
