<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pemberitahuan Pengembalian Dana</title>
</head>
<body style="font-family: sans-serif; background-color: #f8fafc; padding: 24px; color: #1e293b;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; padding: 28px;">
        <h2 style="color: #33204f; margin-top: 0;">DPD JULEHA Kabupaten Brebes</h2>
        <p>Halo, <strong>{{ $user->name }}</strong>,</p>

        @if($actionType === 'ditolak_panitia')
            <p>Mohon maaf, pendaftaran Anda untuk kegiatan berikut belum dapat diterima oleh panitia:</p>
            <div style="background: #fef2f2; border-left: 4px solid #ef4444; padding: 14px 16px; border-radius: 4px; margin: 16px 0;">
                <p style="margin: 4px 0;"><strong>Kegiatan:</strong> {{ $event->title ?? '-' }}</p>
                <p style="margin: 4px 0;"><strong>Catatan / Alasan Panitia:</strong> {{ $enrollment->admin_notes ?: $refund->reason }}</p>
            </div>
            <p>
                Sesuai dengan Kebijakan Pembayaran DPD JULEHA Brebes, pembayaran Anda akan <strong>dikembalikan secara PENUH</strong> (termasuk biaya pendaftaran dan biaya layanan pembayaran).
            </p>
        @elseif($actionType === 'pembatalan_disetujui')
            <p>Permohonan pembatalan keikutsertaan Anda untuk kegiatan berikut telah <strong>disetujui oleh panitia</strong>:</p>
            <div style="background: #f0fdf4; border-left: 4px solid #22c55e; padding: 14px 16px; border-radius: 4px; margin: 16px 0;">
                <p style="margin: 4px 0;"><strong>Kegiatan:</strong> {{ $event->title ?? '-' }}</p>
                <p style="margin: 4px 0;"><strong>Alasan Pengajuan:</strong> {{ $refund->reason }}</p>
                @if($enrollment->cancellation_admin_notes)
                    <p style="margin: 4px 0;"><strong>Catatan Panitia:</strong> {{ $enrollment->cancellation_admin_notes }}</p>
                @endif
            </div>
            <p>
                Sesuai dengan ketentuan pembatalan oleh peserta, dana pendaftaran Anda dicatat untuk pengembalian sebesar rincian di bawah ini.
            </p>
        @elseif($actionType === 'kegiatan_dibatalkan')
            <p>Dengan berat hati kami memberitahukan bahwa pelaksanaan kegiatan berikut telah <strong>dibatalkan oleh panitia</strong>:</p>
            <div style="background: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px 16px; border-radius: 4px; margin: 16px 0;">
                <p style="margin: 4px 0;"><strong>Kegiatan:</strong> {{ $event->title ?? '-' }}</p>
                <p style="margin: 4px 0;"><strong>Alasan Pembatalan:</strong> {{ $refund->reason }}</p>
            </div>
            <p>
                Seluruh pembayaran yang telah Anda lakukan akan <strong>dikembalikan secara PENUH</strong> (biaya pendaftaran beserta biaya layanan pembayaran).
            </p>
        @elseif($actionType === 'refund_selesai')
            <p>Kami memberitahukan bahwa proses pengembalian dana pendaftaran Anda telah <strong>selesai diproses</strong>:</p>
            <div style="background: #f0fdf4; border-left: 4px solid #22c55e; padding: 14px 16px; border-radius: 4px; margin: 16px 0;">
                <p style="margin: 4px 0;"><strong>Kegiatan:</strong> {{ $event->title ?? '-' }}</p>
                <p style="margin: 4px 0;"><strong>Catatan Bendahara:</strong> {{ $refund->notes ?: 'Telah ditransfer / diproses via payment gateway.' }}</p>
            </div>
        @endif

        <!-- Rincian Nominal Refund -->
        <div style="background: #f1f5f9; padding: 16px; border-radius: 6px; margin: 16px 0;">
            <p style="margin: 4px 0;"><strong>Nomor Pesanan (Order ID):</strong> <code style="color: #7248b8; font-weight: bold;">{{ $refund->payment?->order_id }}</code></p>
            <p style="margin: 4px 0;"><strong>Jumlah Pengembalian:</strong> <span style="font-weight: bold; font-size: 16px; color: #0f766e;">{{ $refund->formattedAmount() }}</span></p>
            <p style="margin: 4px 0;"><strong>Status Pengembalian:</strong> <span style="font-weight: bold; color: #7248b8;">{{ $refund->status->label() }}</span></p>
            <p style="margin: 4px 0;"><strong>Estimasi Waktu:</strong> {{ \App\Models\Setting::get('refund_sla_days', '7-14 hari kerja') }}</p>
        </div>

        <p style="font-size: 13px; color: #475569; line-height: 1.5;">
            * Pengembalian dana dilakukan melalui fitur pengembalian dasbor Midtrans atau transfer manual oleh Bendahara DPD JULEHA Brebes. Sistem aplikasi tidak mencatat nomor rekening bank Anda demi privasi dan keamanan. Panitia/Bendahara akan menghubungi Anda melalui kontak resmi bila diperlukan konfirmasi penyaluran dana.
        </p>

        <div style="margin-top: 24px;">
            <a href="{{ url('/dashboard/pembayaran/' . $refund->payment?->order_id) }}" style="background: #7248b8; color: #ffffff; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block;">
                Pantau Status Pembayaran & Pengembalian
            </a>
        </div>

        <p style="margin-top: 24px; font-size: 12px; color: #64748b;">
            Sekretariat DPD JULEHA Kabupaten Brebes &bull; Layanan Informasi Resmi via WhatsApp.
        </p>
    </div>
</body>
</html>

