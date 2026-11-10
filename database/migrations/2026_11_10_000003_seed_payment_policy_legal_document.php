<?php

use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $policyContent = <<<'HTML'
<h2>1. Pembayaran</h2>
<p>Biaya pendaftaran ditampilkan dalam Rupiah pada halaman setiap kegiatan. Pembayaran diproses melalui Midtrans dengan metode yang tersedia. Pesanan harus dibayar paling lambat [ISI] jam sejak dibuat; pesanan yang tidak dibayar kedaluwarsa dan kursi dilepas.</p>

<h2>2. Biaya Layanan Pembayaran</h2>
<p>Biaya layanan pembayaran sebesar Rp [ISI], ditanggung peserta dan ditampilkan terpisah sebelum pembayaran.</p>

<h2>3. Setelah Pembayaran</h2>
<p>Setelah pembayaran: pendaftaran diperiksa panitia; status dapat dilihat di dashboard dan hasilnya diberitahukan lewat email. Jika pendaftaran tidak dapat diterima, seluruh pembayaran termasuk biaya layanan dikembalikan penuh.</p>

<h2>4. Pembatalan oleh Peserta</h2>
<p>Dapat diajukan dengan alasan yang wajar paling lambat 7 hari sebelum hari pelaksanaan (WIB). Panitia menilai setiap permohonan. Jika disetujui, biaya pendaftaran dikembalikan [ISI: penuh/dikurangi biaya layanan]. Pembatalan setelah batas tersebut tidak dapat diterima dan biaya tidak dikembalikan. [ISI: penggantian peserta].</p>

<h2>5. Pembatalan oleh Panitia</h2>
<p>Dikembalikan penuh atau dijadwalkan ulang sesuai pilihan peserta.</p>

<h2>6. Proses Pengembalian Dana</h2>
<p>Diproses dalam [ISI] hari kerja setelah disetujui, melalui metode pembayaran asal atau transfer ke rekening atas nama peserta; data rekening hanya dipakai untuk pengembalian dana.</p>

<h2>7. Pembayaran Ganda atau Gagal</h2>
<p>Hubungi sekretariat dengan nomor pesanan.</p>

<h2>8. Kontak</h2>
<p>[dari pengaturan situs].</p>

<h2>9. Perubahan Kebijakan</h2>
<p>Perubahan kebijakan diumumkan di halaman ini dengan tanggal berlaku.</p>
HTML;

        $doc = LegalDocument::updateOrCreate(
            ['slug' => LegalDocument::SLUG_KEBIJAKAN_PEMBAYARAN],
            [
                'title' => 'Kebijakan Pembayaran & Pengembalian Dana',
                'version' => '1.0',
                'effective_date' => now()->toDateString(),
                'content' => $policyContent,
                'status' => LegalDocument::STATUS_DRAFT,
                'change_summary' => 'Rancangan awal Kebijakan Pembayaran Midtrans dan Pengembalian Dana.',
                'is_mandatory_consent' => false,
                'published_at' => null,
            ]
        );

        LegalDocumentVersion::updateOrCreate(
            [
                'legal_document_id' => $doc->id,
                'version' => '1.0',
            ],
            [
                'effective_date' => now()->toDateString(),
                'content' => $policyContent,
                'change_summary' => 'Draf awal Kebijakan Pembayaran.',
                'published_at' => null,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $doc = LegalDocument::where('slug', LegalDocument::SLUG_KEBIJAKAN_PEMBAYARAN)->first();
        if ($doc) {
            $doc->versions()->delete();
            $doc->delete();
        }
    }
};
