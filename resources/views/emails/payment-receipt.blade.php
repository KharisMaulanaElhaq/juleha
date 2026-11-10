<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran Pendaftaran</title>
</head>
<body style="font-family: sans-serif; background-color: #f8fafc; padding: 24px; color: #1e293b;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; padding: 28px;">
        <h2 style="color: #33204f; margin-top: 0;">Bukti Pembayaran Pendaftaran</h2>
        <p>Halo, <strong>{{ $user->name }}</strong>,</p>
        <p>Terima kasih. Pembayaran biaya pendaftaran kegiatan Anda telah kami terima.</p>

        <div style="background: #f1f5f9; padding: 16px; border-radius: 6px; margin: 16px 0;">
            <p style="margin: 4px 0;"><strong>Nomor Pesanan (Order ID):</strong> <code style="color: #7248b8; font-weight: bold;">{{ $payment->order_id }}</code></p>
            <p style="margin: 4px 0;"><strong>Kegiatan:</strong> {{ $event->title ?? '-' }}</p>
            <p style="margin: 4px 0;"><strong>Biaya Pendaftaran:</strong> {{ $payment->formattedBaseAmount() }}</p>
            @if($payment->service_fee > 0)
                <p style="margin: 4px 0;"><strong>Biaya Layanan Pembayaran:</strong> {{ $payment->formattedServiceFee() }}</p>
            @endif
            <p style="margin: 4px 0; font-size: 16px;"><strong>Total Dibayar:</strong> <span style="color: #15803d; font-weight: bold;">{{ $payment->formattedAmount() }}</span></p>
            <p style="margin: 4px 0;"><strong>Waktu Pembayaran:</strong> {{ $payment->paid_at ? $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}</p>
            @if($payment->payment_type)
                <p style="margin: 4px 0;"><strong>Metode Pembayaran:</strong> {{ strtoupper($payment->payment_type) }}</p>
            @endif
        </div>

        <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 4px; margin: 16px 0;">
            <p style="margin: 0; font-size: 14px; color: #1e40af;">
                <strong>Informasi Verifikasi:</strong><br>
                Pembayaran diterima. Pendaftaran Anda sedang diperiksa panitia DPD JULEHA Brebes. Anda akan menerima pemberitahuan lebih lanjut setelah berkas dan kesesuaian data diverifikasi.
            </p>
        </div>

        <div style="margin-top: 24px;">
            <a href="{{ url('/dashboard/pembayaran/' . $payment->order_id) }}" style="background: #7248b8; color: #ffffff; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block;">
                Lihat Rincian Pembayaran
            </a>
        </div>

        <p style="margin-top: 24px; font-size: 13px; color: #64748b;">
            Bukti ini diterbitkan secara otomatis oleh sistem DPD JULEHA Kabupaten Brebes. Simpan bukti pembayaran ini sebagai referensi administrasi Anda.
        </p>
    </div>
</body>
</html>

